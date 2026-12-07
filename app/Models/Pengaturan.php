<?php

namespace App\Models;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $fillable = [
        'lama_maks_pinjam', 'reminder_otomatis', 'reminder_h_min_1', 'reminder_hari_h', 'reminder_terlambat', 'jam_kirim',
        'kanal_whatsapp', 'kanal_email', 'kanal_telegram', 'catat_aktivitas', 'templat_pesan',
        'telegram_staff_chat_id', 'telegram_staff_nama', 'telegram_staff_kode', 'rekap_terakhir',
        'kanal_notif', 'staff_whatsapp', 'staff_email', 'pengingat_sebelum',
    ];
    protected $casts = [
        'reminder_otomatis' => 'boolean',
        'kanal_whatsapp' => 'boolean',
        'kanal_email' => 'boolean',
        'kanal_telegram' => 'boolean',
        'reminder_h_min_1' => 'boolean',
        'reminder_hari_h' => 'boolean',
        'reminder_terlambat' => 'boolean',
        'catat_aktivitas' => 'boolean',
        'rekap_terakhir' => 'date',
        'pengingat_sebelum' => 'array',
    ];

    public const TEMPLAT_DEFAULT = 'Halo [Nama Peminjam], aset [Nama Aset] yang kamu pinjam harus dikembalikan pada [Tanggal Kembali]. Silakan kembalikan ke Admin Prodi D3 SIA. Terima kasih.';

    public static function ambil(): self
    {
        return static::first() ?? static::create(['templat_pesan' => self::TEMPLAT_DEFAULT, 'telegram_staff_kode' => Str::random(20)]);
    }

    /** Jam rekap pagi, mis. "07:00". */
    public function getJamAttribute(): string
    {
        return substr((string) $this->jam_kirim, 0, 5);
    }

    /** Pilihan pengingat ke staff sebelum deadline (menit => label). */
    public const PENGINGAT = [
        30 => '30 menit', 60 => '1 jam', 180 => '3 jam', 360 => '6 jam',
        1440 => '1 hari', 2880 => '2 hari', 4320 => '3 hari',
    ];

    /** Menit-menit pengingat yang aktif, urut dari yang paling jauh. @return int[] */
    public function pengingatAktif(): array
    {
        $menit = array_map('intval', (array) ($this->pengingat_sebelum ?? []));
        $menit = array_values(array_intersect($menit, array_keys(self::PENGINGAT)));
        rsort($menit);
        return $menit;
    }

    public static function labelPengingat(?int $menit): string
    {
        return self::PENGINGAT[$menit] ?? ($menit . ' menit');
    }

    /** lama_maks_pinjam = 0 berarti tanpa batas. */
    public const TANPA_BATAS = 0;

    /** Batas atas teknis kalau tanpa batas (supaya tanggal tidak ngawur). */
    public const LAMA_PALING_LAMA = 365;

    public function tanpaBatas(): bool
    {
        return (int) $this->lama_maks_pinjam === self::TANPA_BATAS;
    }

    /** Dipakai untuk validasi/atribut max di form peminjaman. */
    public function maksHari(): int
    {
        return $this->tanpaBatas() ? self::LAMA_PALING_LAMA : (int) $this->lama_maks_pinjam;
    }

    /** "7 hari" atau "tanpa batas". */
    public function getLamaMaksTeksAttribute(): string
    {
        return $this->tanpaBatas() ? 'tanpa batas' : $this->lama_maks_pinjam . ' hari';
    }

    public const KANAL_NOTIF =['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'email' => 'Email'];

    /** Telegram staff sudah ditautkan lewat QR (khusus kanal Telegram). */
    public function staffTerhubung(): bool
    {
        return filled($this->telegram_staff_chat_id);
    }

    /** Tujuan notifikasi untuk kanal yang dipilih (chat ID / nomor WA / email), null kalau belum diisi. */
    public function tujuanNotif(): ?string
    {
        return match ($this->kanal_notif) {
            'whatsapp' => $this->staff_whatsapp,
            'email' => $this->staff_email,
            default => $this->telegram_staff_chat_id,
        } ?: null;
    }

    public function getKanalNotifLabelAttribute(): string
    {
        return self::KANAL_NOTIF[$this->kanal_notif] ?? 'Telegram';
    }

    /** Kode rahasia untuk menautkan Telegram staff (dibuat ulang setiap kali diputus). */
    public function kodeStaff(): string
    {
        if (! $this->telegram_staff_kode) {
            $this->update(['telegram_staff_kode' => Str::random(20)]);
        }
        return $this->telegram_staff_kode;
    }

    public function linkStaff(): ?string
    {
        $bot = config('services.telegram.username');
        return $bot ? 'https://t.me/' . $bot . '?start=' . $this->kodeStaff() : null;
    }

    public function perintahStaff(): string
    {
        return '/start ' . $this->kodeStaff();
    }

    /** QR (SVG) dari link Start, dibuat lokal tanpa API. */
    public function qrStaff(int $ukuran = 180): ?string
    {
        return self::qr($this->linkStaff(), $ukuran);
    }

    /** Link bot untuk umum (mahasiswa/dosen) — tanya ketersediaan aset. */
    public static function linkBot(): ?string
    {
        $bot = config('services.telegram.username');
        return $bot ? 'https://t.me/' . $bot : null;
    }

    public static function qrBot(int $ukuran = 180): ?string
    {
        return self::qr(self::linkBot(), $ukuran);
    }

    private static function qr(?string $link, int $ukuran): ?string
    {
        if (! $link) {
            return null;
        }
        $svg = (new Writer(new ImageRenderer(new RendererStyle($ukuran, 1), new SvgImageBackEnd())))->writeString($link);
        return preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    }
}
