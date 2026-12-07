<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TelegramService
{
    public function siap(): bool
    {
        return filled(config('services.telegram.token'));
    }

    private function url(string $metode): string
    {
        return 'https://api.telegram.org/bot' . config('services.telegram.token') . '/' . $metode;
    }

    /** @return array{ok: bool, respon: string} */
    public function kirim(string $chatId, string $pesan): array
    {
        if (! $this->siap()) {
            return ['ok' => false, 'respon' => 'Token bot Telegram belum diisi di .env (TELEGRAM_BOT_TOKEN).'];
        }

        // Telegram membatasi 4096 karakter per pesan: pesan panjang dipecah per paragraf.
        foreach ($this->potong($pesan) as $bagian) {
            try {
                $res = Http::timeout(15)->post($this->url('sendMessage'), [
                    'chat_id' => $chatId,
                    'text' => $bagian,
                ]);
                if (! $res->successful() || $res->json('ok') !== true) {
                    return ['ok' => false, 'respon' => mb_substr($res->json('description') ?? $res->body(), 0, 1000)];
                }
            } catch (\Throwable $e) {
                return ['ok' => false, 'respon' => $e->getMessage()];
            }
        }
        return ['ok' => true, 'respon' => 'Terkirim ke chat ' . $chatId];
    }

    /** @return string[] */
    private function potong(string $pesan, int $maks = 3900): array
    {
        $hasil = [];
        $isi = '';
        foreach (explode("

", $pesan) as $paragraf) {
            if ($isi !== '' && mb_strlen($isi) + mb_strlen($paragraf) + 2 > $maks) {
                $hasil[] = $isi;
                $isi = '';
            }
            $isi .= ($isi === '' ? '' : "

") . $paragraf;
        }
        $hasil[] = $isi;
        // Paragraf tunggal yang masih kepanjangan dipotong paksa.
        return array_merge(...array_map(fn ($b) => mb_str_split($b, $maks), $hasil));
    }

    /** Tampilkan status "sedang mengetik…" selama asisten menyusun jawaban. */
    public function ketik(string $chatId): void
    {
        try {
            Http::timeout(5)->post($this->url('sendChatAction'), ['chat_id' => $chatId, 'action' => 'typing']);
        } catch (\Throwable) {
        }
    }

    /** Pasang webhook: Telegram mengirim setiap pesan ke $url dengan header rahasia. */
    public function pasangWebhook(string $url, string $rahasia): array
    {
        $res = Http::timeout(15)->post($this->url('setWebhook'), [
            'url' => $url,
            'secret_token' => $rahasia,
            'allowed_updates' => ['message'],
            'drop_pending_updates' => true,
        ]);
        return ['ok' => $res->json('ok') === true, 'respon' => $res->json('description') ?? $res->body()];
    }

    public function hapusWebhook(): array
    {
        $res = Http::timeout(15)->post($this->url('deleteWebhook'));
        return ['ok' => $res->json('ok') === true, 'respon' => $res->json('description') ?? $res->body()];
    }

    public function infoWebhook(): array
    {
        return Http::timeout(15)->get($this->url('getWebhookInfo'))->json('result') ?? [];
    }

    /** Daftarkan perintah supaya muncul di menu "/" Telegram. */
    public function aturMenu(): bool
    {
        if (! $this->siap()) {
            return false;
        }
        $res = Http::timeout(15)->post($this->url('setMyCommands'), ['commands' => [
            ['command' => 'aset', 'description' => 'Daftar aset yang tersedia'],
            ['command' => 'reset', 'description' => 'Mulai obrolan baru dengan asisten'],
            ['command' => 'telat', 'description' => '(Staff) Daftar aset yang terlambat'],
        ]]);
        return $res->successful() && $res->json('ok') === true;
    }

    /**
     * Pesan baru untuk bot sejak $offset (update_id terakhir + 1). Telegram menganggap
     * update di bawah offset sudah dibaca, jadi tidak akan dikirim ulang.
     * @return array<int, array>
     */
    public function ambilUpdate(int $offset): array
    {
        $res = Http::timeout(15)->get($this->url('getUpdates'), [
            'offset' => $offset,
            'timeout' => 0,
            'allowed_updates' => json_encode(['message']),
        ]);
        if (! $res->successful() || $res->json('ok') !== true) {
            throw new \RuntimeException($res->json('description') ?? 'Gagal menghubungi Telegram.');
        }
        return $res->json('result', []);
    }

    /**
     * Daftar chat yang pernah mengirim pesan ke bot (untuk mencari chat ID peminjam).
     * @return array<int, array{chat_id: string, nama: string, username: ?string, pesan: ?string}>
     */
    public function chatTerbaru(): array
    {
        $res = Http::timeout(15)->get($this->url('getUpdates'));
        if (! $res->successful() || $res->json('ok') !== true) {
            throw new \RuntimeException($res->json('description') ?? 'Gagal menghubungi Telegram.');
        }

        $chat = [];
        foreach ($res->json('result', []) as $u) {
            $m = $u['message'] ?? null;
            if (! $m) {
                continue;
            }
            $c = $m['chat'];
            $chat[$c['id']] = [
                'chat_id' => (string) $c['id'],
                'nama' => trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?: ($c['title'] ?? '-'),
                'username' => $c['username'] ?? null,
                'pesan' => $m['text'] ?? null,
            ];
        }
        return array_values($chat);
    }
}
