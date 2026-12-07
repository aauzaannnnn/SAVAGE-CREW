<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengembalian extends Model
{
    protected $table = 'pengembalian';
    protected $fillable = ['peminjaman_id', 'tanggal_dikembalikan', 'hari_terlambat', 'ketepatan', 'kondisi_kembali', 'catatan', 'user_id'];
    protected $casts = ['tanggal_dikembalikan' => 'date'];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
