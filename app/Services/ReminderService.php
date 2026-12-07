<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Models\Reminder;
use Illuminate\Support\Collection;

/**
 * Notifikasi peminjaman ke Telegram staff prodi (bukan ke peminjam):
 * - satu notifikasi per peminjaman, dikirim begitu lewat deadline (tanggal + jam kembali);
 * - rekap pagi berisi semua aset yang masih terlambat.
 */
class ReminderService
{
    public function __construct(
        private TelegramService $telegram,
        private WhatsAppService $wa,
        private EmailService $email,
    ) {}

    /** Jadwalkan pengingat sebelum deadline + notifikasi telat untuk satu peminjaman. */
    public function jadwalkan(Peminjaman $p): int
    {
        if (! Pengaturan::ambil()->reminder_otomatis) {
            return 0;
        }
        $n = $this->jadwalkanPengingat($p);
        $p->reminder()->create([
            'jenis' => 'terlambat',
            'kanal' => 'staff',
            'jadwal_kirim' => $p->batas->copy()->addMinute(),
            'status' => 'terjadwal',
        ]);
        return $n + 1;
    }

    /** Buat pengingat "X sebelum deadline" yang waktunya belum lewat. */
    private function jadwalkanPengingat(Peminjaman $p): int
    {
        $n = 0;
        foreach (Pengaturan::ambil()->pengingatAktif() as $menit) {
            $jadwal = $p->batas->copy()->subMinutes($menit);
            if ($jadwal->isFuture()) {
                $p->reminder()->create([
                    'jenis' => 'sebelum',
                    'menit_sebelum' => $menit,
                    'kanal' => 'staff',
                    'jadwal_kirim' => $jadwal,
                    'status' => 'terjadwal',
                ]);
                $n++;
            }
        }
        return $n;
    }

    /** Setelan pengingat diubah: susun ulang pengingat untuk semua peminjaman aktif. */
    public function sinkronPengingat(): int
    {
        Reminder::where('kanal', 'staff')->where('jenis', 'sebelum')->where('status', 'terjadwal')
            ->update(['status' => 'dibatalkan']);
        if (! Pengaturan::ambil()->reminder_otomatis) {
            return 0;
        }
        return Peminjaman::where('status', 'dipinjam')->get()->sum(fn ($p) => $this->jadwalkanPengingat($p));
    }

    public function pesanSebelum(Peminjaman $p, ?int $menit): string
    {
        $p->loadMissing('peminjam', 'aset');
        return '⏰ PENGINGAT: ' . Pengaturan::labelPengingat($menit) . " lagi deadline\n\n"
            . "Aset: {$p->aset->nama} ({$p->aset->kode_aset})\n"
            . "Peminjam: {$p->peminjam->nama} ({$p->peminjam->kode_peminjam})\n"
            . "ID pinjam: {$p->kode_pinjam}\n"
            . "Deadline: {$p->batas_teks}\n\n"
            . 'Silakan ingatkan peminjam agar mengembalikan tepat waktu.';
    }

    /** Kirim ke staff lewat kanal yang dipilih di halaman Reminder. @return array{ok: bool, respon: string} */
    public function kirimKeStaff(string $pesan, string $subjek = 'Notifikasi PAIS'): array
    {
        $set = Pengaturan::ambil();
        $tujuan = $set->tujuanNotif();
        if (! $tujuan) {
            return ['ok' => false, 'respon' => match ($set->kanal_notif) {
                'whatsapp' => 'Nomor WhatsApp staff belum diisi (halaman Reminder).',
                'email' => 'Email staff belum diisi (halaman Reminder).',
                default => 'Telegram staff belum dihubungkan (scan QR di halaman Reminder/Pengaturan).',
            }];
        }

        $hasil = match ($set->kanal_notif) {
            'whatsapp' => $this->wa->kirim($tujuan, $pesan),
            'email' => $this->email->kirim($tujuan, $subjek, $pesan),
            default => $this->telegram->kirim($tujuan, $pesan),
        };
        $hasil['respon'] = $set->kanal_notif_label . ': ' . $hasil['respon'];
        return $hasil;
    }

    public function pesanTelat(Peminjaman $p): string
    {
        $p->loadMissing('peminjam', 'aset');
        return "⚠️ ASET BELUM DIKEMBALIKAN\n\n"
            . "Aset: {$p->aset->nama} ({$p->aset->kode_aset})\n"
            . "Peminjam: {$p->peminjam->nama} ({$p->peminjam->kode_peminjam})\n"
            . "ID pinjam: {$p->kode_pinjam}\n"
            . "Deadline: {$p->batas_teks}\n"
            . "Terlambat: {$p->lama_telat}";
    }

    public function kirim(Reminder $r): bool
    {
        $r->loadMissing('peminjaman.peminjam', 'peminjaman.aset');
        // Pengingat yang telat diproses (deadline sudah lewat) tidak relevan lagi: notif telat yang menyusul.
        if ($r->jenis === 'sebelum' && $r->peminjaman->batas->isPast()) {
            $r->update(['status' => 'dibatalkan', 'respon' => 'Deadline sudah lewat sebelum pengingat dikirim.']);
            return true;
        }
        $hasil = $r->jenis === 'sebelum'
            ? $this->kirimKeStaff($this->pesanSebelum($r->peminjaman, $r->menit_sebelum), 'Pengingat deadline: ' . $r->peminjaman->aset->nama)
            : $this->kirimKeStaff($this->pesanTelat($r->peminjaman), 'Aset terlambat: ' . $r->peminjaman->aset->nama);

        $r->update([
            'status' => $hasil['ok'] ? 'terkirim' : 'gagal',
            'dikirim_pada' => now(),
            'respon' => $hasil['respon'],
        ]);
        return $hasil['ok'];
    }

    /** @return Collection<int, Peminjaman> */
    public function daftarTelat(): Collection
    {
        return Peminjaman::with('peminjam', 'aset')->terlambat()->orderByRaw(Peminjaman::SQL_BATAS)->get();
    }

    /** Teks rekap semua aset yang masih terlambat. */
    public function pesanRekap(bool $pagi = false): string
    {
        $telat = $this->daftarTelat();
        if ($telat->isEmpty()) {
            return '✅ Tidak ada aset yang terlambat dikembalikan.';
        }
        $baris = $telat->values()->map(fn ($p, $i) => ($i + 1) . ". {$p->aset->nama} ({$p->aset->kode_aset})\n"
            . "   {$p->peminjam->nama} ({$p->peminjam->kode_peminjam})\n"
            . "   Deadline {$p->batas_teks} · telat {$p->lama_telat}")->implode("\n\n");

        return ($pagi ? '📋 REKAP PAGI · ' . tanggalIndo(today()) . "\n" : "📋 ASET TERLAMBAT\n")
            . "{$telat->count()} aset belum dikembalikan:\n\n" . $baris;
    }

    /** Daftar aset yang bisa dipinjam sekarang, dikelompokkan per kategori (perintah /aset di bot). */
    public function pesanAsetTersedia(): string
    {
        $aset = \App\Models\Aset::with('kategori', 'lokasi')->where('status', 'tersedia')->orderBy('kode_aset')->get();
        if ($aset->isEmpty()) {
            return '📦 Tidak ada aset yang tersedia saat ini.';
        }

        $blok = $aset->groupBy(fn ($a) => $a->kategori->nama ?? 'Lainnya')->sortKeys()->map(function ($isi, $kategori) {
            return "▪️ {$kategori} ({$isi->count()})
" . $isi->map(function ($a) {
                $kondisi = $a->kondisi !== 'baik' ? ' · ' . strtolower($a->kondisi_label) : '';
                return "   {$a->kode_aset} · {$a->nama} — {$a->lokasi->nama}{$kondisi}";
            })->implode("
");
        })->implode("

");

        return "📦 ASET TERSEDIA ({$aset->count()})

{$blok}";
    }

    public function pesanBantuan(): string
    {
        return "Perintah bot PAIS:

/aset — daftar aset yang tersedia
/telat — daftar aset yang terlambat dikembalikan

Notifikasi telat dikirim otomatis begitu lewat deadline, dan rekap tiap pagi.";
    }

    /** Kirim rekap pagi sekali sehari setelah jam rekap. Tidak dikirim kalau tidak ada yang telat. */
    public function rekapPagi(bool $paksa = false): ?array
    {
        $set = Pengaturan::ambil();
        if (! $paksa) {
            if (! $set->reminder_otomatis || now()->format('H:i') < $set->jam || $set->rekap_terakhir?->isToday()) {
                return null;
            }
            $set->update(['rekap_terakhir' => today()]);
            if ($this->daftarTelat()->isEmpty()) {
                return null;
            }
        }
        return $this->kirimKeStaff($this->pesanRekap(true), 'Rekap aset terlambat ' . tanggalIndo(today()));
    }

    /** Peringatan konfigurasi untuk ditampilkan di halaman. */
    public function kanalBelumSiap(): array
    {
        $set = Pengaturan::ambil();
        return array_values(array_filter(match ($set->kanal_notif) {
            'whatsapp' => [
                ! config('services.whatsapp.token') ? 'Token WhatsApp gateway belum diisi di .env (WA_GATEWAY_TOKEN).' : null,
                ! $set->staff_whatsapp ? 'Nomor WhatsApp staff belum diisi.' : null,
            ],
            'email' => [
                ! $this->email->siap() ? 'Email belum disetel di .env (MAIL_MAILER, akun SMTP).' : null,
                ! $set->staff_email ? 'Email staff belum diisi.' : null,
            ],
            default => [
                ! $this->telegram->siap() ? 'Token bot belum diisi di .env (TELEGRAM_BOT_TOKEN).' : null,
                ! $set->staffTerhubung() ? 'Telegram staff belum dihubungkan.' : null,
            ],
        }));
    }
}
