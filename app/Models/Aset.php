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

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getKondisiLabelAttribute(): string
    {
        return self::KONDISI[$this->kondisi] ?? $this->kondisi;
    }
}
