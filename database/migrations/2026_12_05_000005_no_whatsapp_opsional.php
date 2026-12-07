<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kontak peminjam tidak lagi diisi di form peminjaman (notifikasi dikirim ke staff).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjam', function (Blueprint $t) {
            $t->string('no_whatsapp')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('peminjam', function (Blueprint $t) {
            $t->string('no_whatsapp')->nullable(false)->change();
        });
    }
};
