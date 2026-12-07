<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposal extends Model
{
    protected $table = 'disposal';
    protected $fillable = ['kode_disposal', 'aset_id', 'alasan', 'tanggal', 'keterangan', 'user_id'];
    protected $casts = ['tanggal' => 'date'];

    public const ALASAN = ['Rusak berat tidak dapat diperbaiki', 'Biaya perbaikan terlalu tinggi', 'Usang / tidak layak pakai', 'Hilang', 'Lainnya'];

    public function aset()
    {
        return $this->belongsTo(Aset::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
