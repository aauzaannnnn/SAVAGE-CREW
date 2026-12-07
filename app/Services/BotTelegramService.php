<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Memproses satu pesan yang masuk ke bot (dipakai webhook maupun polling):
 * - "/start KODE" dari QR di Pengaturan → tautkan chat sebagai Telegram staff;
 * - staff: /aset, /telat, /reset; pertanyaan bebas dijawab asisten AI;
 * - siapa pun (mahasiswa, dosen): ditanya-jawab oleh asisten AI soal aset & ketersediaannya.
 */
class BotTelegramService
{
    public function __construct(
        private TelegramService $telegram,
        private ReminderService $reminder,
        private AsistenAiService $ai,
    ) {}

    /** @return string|null teks balasan yang dikirim (null kalau pesan diabaikan) */
    public function proses(array $update): ?string
    {
        $m = $update['message'] ?? null;
        if (! $m || ($m['chat']['type'] ?? '') !== 'private' || ! isset($m['text'])) {
            return null;
        }

        $chatId = (string) $m['chat']['id'];
        $teks = trim($m['text']);
        $nama = trim(($m['chat']['first_name'] ?? '') . ' ' . ($m['chat']['last_name'] ?? '')) ?: ($m['chat']['username'] ?? $chatId);
        $this->catatChat($chatId, $nama, $m['chat']['username'] ?? null, $teks);

        $balasan = $this->balas($chatId, $nama, $teks);
        $this->telegram->kirim($chatId, $balasan);
        return $balasan;
    }

    private function balas(string $chatId, string $nama, string $teks): string
    {
        $set = Pengaturan::ambil();
        $staff = $set->telegram_staff_chat_id === $chatId;
        $perintah = strtolower(preg_replace('/@\w+$/', '', strtok($teks, ' ') ?: ''));
        $argumen = trim(substr($teks, strlen(strtok($teks, ' ') ?: '')));

        // Penautan Telegram staff: "/start KODE" dari QR, atau kodenya ditempel langsung.
        $kode = in_array($perintah, ['/start', '/mulai'], true) ? $argumen : $teks;
        if ($kode !== '' && $set->telegram_staff_kode && hash_equals($set->telegram_staff_kode, $kode)) {
            $set->update(['telegram_staff_chat_id' => $chatId, 'telegram_staff_nama' => $nama]);
            catatLog('Telegram', "Telegram staff dihubungkan ke {$nama}");
            $this->telegram->aturMenu();
            return "✅ Terhubung sebagai staff prodi PAIS.\n\nBot akan mengabari kamu di sini begitu ada aset yang lewat deadline, dan mengirim rekap tiap pagi jam {$set->jam}.\n\n"
                . "Perintah: /aset (aset tersedia), /telat (aset terlambat). Kamu juga bisa bertanya bebas ke asisten AI.";
        }

        if ($perintah === '/start' || $perintah === '/mulai') {
            Cache::forget($this->ai->kunciRiwayat($chatId));
            return "Halo {$nama}! 👋 Aku asisten aset Prodi D3 SIA.\n\n"
                . "Tanya aja soal barang yang bisa dipinjam, misalnya:\n• \"Proyektor ada yang kosong?\"\n• \"Kamera Canon dipinjam sampai kapan?\"\n• \"Ada barang apa aja di kategori elektronik?\"\n\n"
                . "Peminjaman tetap dilakukan langsung ke staff prodi ya.";
        }
        if ($perintah === '/reset') {
            Cache::forget($this->ai->kunciRiwayat($chatId));
            return 'Oke, obrolan sebelumnya sudah aku lupakan. Mau tanya apa?';
        }
        if ($staff && $perintah === '/telat') {
            return $this->reminder->pesanRekap();
        }
        if ($perintah === '/aset') {
            return $this->reminder->pesanAsetTersedia();
        }

        // Batasi supaya kuota API tidak habis oleh satu orang.
        $kunci = 'bot-ai:' . $chatId;
        if (RateLimiter::tooManyAttempts($kunci, $staff ? 60 : 15)) {
            return 'Pertanyaanmu banyak banget nih 😅 Coba lagi beberapa menit lagi ya.';
        }
        RateLimiter::hit($kunci, 600);

        $this->telegram->ketik($chatId);
        return $this->ai->jawab($chatId, $teks, $staff);
    }

    private function catatChat(string $chatId, string $nama, ?string $username, string $teks): void
    {
        $terakhir = Cache::get('telegram_chat_terakhir', []);
        unset($terakhir[$chatId]);
        $terakhir[$chatId] = ['chat_id' => $chatId, 'nama' => $nama, 'username' => $username, 'pesan' => mb_substr($teks, 0, 100)];
        Cache::forever('telegram_chat_terakhir', array_slice($terakhir, -20, null, true));
    }
}
