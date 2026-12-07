<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Notifikasi ke Telegram staff punya kanal sendiri ("staff"), terpisah dari riwayat reminder lama ke peminjam.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE reminder MODIFY kanal ENUM('whatsapp','email','telegram','staff') NOT NULL DEFAULT 'staff'");
        // Yang masih terjadwal semuanya dibuat oleh migrasi notifikasi staff.
        DB::table('reminder')->where('status', 'terjadwal')->update(['kanal' => 'staff']);
    }

    public function down(): void
    {
        DB::table('reminder')->where('kanal', 'staff')->update(['kanal' => 'telegram']);
        DB::statement("ALTER TABLE reminder MODIFY kanal ENUM('whatsapp','email','telegram') NOT NULL DEFAULT 'whatsapp'");
    }
};
