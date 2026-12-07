<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Notifikasi ke staff bisa lewat satu kanal pilihan: Telegram, WhatsApp, atau Email.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan', function (Blueprint $t) {
            $t->enum('kanal_notif', ['telegram', 'whatsapp', 'email'])->default('telegram');
            $t->string('staff_whatsapp', 20)->nullable();
            $t->string('staff_email')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $t) {
            $t->dropColumn(['kanal_notif', 'staff_whatsapp', 'staff_email']);
        });
    }
};
