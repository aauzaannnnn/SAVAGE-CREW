<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peminjam extends Model
{
    protected $table = 'peminjam';
    // Kolom kontak (WA, email, Telegram) disimpan untuk data lama; notifikasi kini dikirim ke staff prodi.
    protected $fillable = ['kode_peminjam', 'nama', 'jenis', 'kelas', 'no_whatsapp', 'email', 'telegram_chat_id'];

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class);
    }
}
