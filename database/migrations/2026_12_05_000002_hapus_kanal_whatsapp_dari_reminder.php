<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reminder tidak lagi dikirim lewat WhatsApp, hanya email dan Telegram.
 * Nomor WhatsApp peminjam tetap disimpan sebagai kontak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->boolean('kanal_whatsapp')->default(false)->change();
        });
        DB::table('pengaturan')->update(['kanal_whatsapp' => false]);

        // Reminder WA yang belum terkirim atau gagal tidak akan diproses lagi.
        DB::table('reminder')
            ->where('kanal', 'whatsapp')
            ->whereIn('status', ['terjadwal', 'gagal'])
            ->update(['status' => 'dibatalkan', 'respon' => 'Kanal WhatsApp dinonaktifkan untuk reminder.', 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->boolean('kanal_whatsapp')->default(true)->change();
        });
    }
};
