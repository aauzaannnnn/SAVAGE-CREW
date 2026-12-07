<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $table = 'reminder';
    protected $fillable = ['peminjaman_id', 'jenis', 'menit_sebelum', 'kanal', 'jadwal_kirim', 'status', 'dikirim_pada', 'respon'];
    protected $casts = ['jadwal_kirim' => 'datetime', 'dikirim_pada' => 'datetime'];

    public const JENIS = ['h_min_1' => 'H-1', 'hari_h' => 'Hari H', 'terlambat' => 'Terlambat'];
    /** Label semua kanal, termasuk WhatsApp untuk riwayat lama. */
    public const KANAL = ['whatsapp' => 'WhatsApp', 'email' => 'Email', 'telegram' => 'Telegram', 'staff' => 'Telegram staff'];
    public const JENIS_STAFF = ['sebelum' => 'Pengingat deadline', 'terlambat' => 'Terlambat'];

    /** Kanal yang bisa dipilih untuk reminder sekarang. */
    public const KANAL_TERSEDIA = ['email' => 'Email', 'telegram' => 'Telegram'];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class);
    }
}
