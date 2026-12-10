<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aset extends Model
{
    use SoftDeletes;

    protected $table = 'aset';
    protected $fillable = ['kode_aset', 'nama', 'kategori_id', 'lokasi_id', 'status', 'kondisi', 'barcode_path', 'dicek_pada'];
    protected $casts = ['dicek_pada' => 'date'];

    public const STATUS = [
        'tersedia' => 'Tersedia',
        'dipinjam' => 'Dipinjam',
        'perbaikan' => 'Perbaikan',
        'tidak_aktif' => 'Tidak aktif',
        'didisposal' => 'Didisposal',
    ];

    public const KONDISI = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak ringan',
        'rusak_berat' => 'Rusak berat',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class);
    }

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function disposal()
    {
        return $this->hasOne(Disposal::class);
    }

    public function scopeAktif($q)
    {
        return $q->where('status', '!=', 'didisposal');
    }

    /**
     * Barcode EAN-8 dibuat dari nomor kode aset: AST-0001 -> 0000001 + digit cek = 00000017.
     * Tidak perlu kolom tambahan karena bisa dihitung bolak-balik.
     */
    public static function ean8Dari(string $kode): string
    {
        $tujuh = str_pad((string) (int) preg_replace('/\D/', '', $kode), 7, '0', STR_PAD_LEFT);
        return $tujuh . self::digitCek($tujuh);
    }

    private static function digitCek(string $tujuh): int
    {
        $jumlah = 0;
        for ($i = 0; $i < 7; $i++) {
            $jumlah += (int) $tujuh[$i] * ($i % 2 === 0 ? 3 : 1);
        }
        return (10 - $jumlah % 10) % 10;
    }

    /** Hasil scan (EAN-8 atau kode AST-xxxx yang diketik) -> kode_aset. */
    public static function kodeDariScan(?string $input): string
    {
        $input = strtoupper(trim((string) $input));

        // Sebagian scanner menambah awalan jenis kode (AIM "]E4" atau Honeywell "D" untuk EAN-8)
        // dan/atau tidak mengirim digit cek. Contoh: "D0000004" = EAN-8 0000004(8).
        $angka = preg_replace('/^\][A-Z0-9]\d|^[A-Z](?=\d{7,8}$)/', '', $input);

        if (preg_match('/^\d{8}$/', $angka) && (int) $angka[7] === self::digitCek(substr($angka, 0, 7))) {
            $angka = substr($angka, 0, 7);
        }
        if (preg_match('/^\d{7}$/', $angka)) {
            return 'AST-' . str_pad((string) (int) $angka, 4, '0', STR_PAD_LEFT);
        }
        return $input;
    }

    public function getEan8Attribute(): string
    {
        return self::ean8Dari($this->kode_aset);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getKondisiLabelAttribute(): string
    {
        return self::KONDISI[$this->kondisi] ?? $this->kondisi;
    }
}
