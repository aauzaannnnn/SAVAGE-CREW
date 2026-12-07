<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kontak tambahan peminjam
        Schema::table('peminjam', function (Blueprint $table) {
            $table->string('email')->nullable()->after('no_whatsapp');
            $table->string('telegram_chat_id', 50)->nullable()->after('email');
        });

        // Setiap baris reminder sekarang milik satu kanal
        Schema::table('reminder', function (Blueprint $table) {
            $table->enum('kanal', ['whatsapp', 'email', 'telegram'])->default('whatsapp')->after('jenis');
        });

        // Pengaturan: kanal bisa lebih dari satu
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->boolean('kanal_whatsapp')->default(true)->after('jam_kirim');
            $table->boolean('kanal_email')->default(true)->after('kanal_whatsapp');
            $table->boolean('kanal_telegram')->default(true)->after('kanal_email');
        });
        DB::table('pengaturan')->update(['kanal_whatsapp' => true]);

        Schema::table('pengaturan', function (Blueprint $table) {
            $table->dropColumn('kanal');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->string('kanal')->default('whatsapp')->after('jam_kirim');
            $table->dropColumn(['kanal_whatsapp', 'kanal_email', 'kanal_telegram']);
        });
        Schema::table('reminder', fn (Blueprint $t) => $t->dropColumn('kanal'));
        Schema::table('peminjam', fn (Blueprint $t) => $t->dropColumn(['email', 'telegram_chat_id']));
    }
};
