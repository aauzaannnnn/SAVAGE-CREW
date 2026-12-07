<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pengingat ke staff sebelum deadline, waktunya bisa diatur (mis. 1 jam / 1 hari sebelum). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan', function (Blueprint $t) {
            $t->json('pengingat_sebelum')->nullable()->after('jam_kirim');
        });
        DB::table('pengaturan')->update(['pengingat_sebelum' => json_encode([60])]);

        DB::statement("ALTER TABLE reminder MODIFY jenis ENUM('h_min_1','hari_h','terlambat','sebelum') NOT NULL");
        Schema::table('reminder', function (Blueprint $t) {
            $t->unsignedSmallInteger('menit_sebelum')->nullable()->after('jenis');
        });
    }

    public function down(): void
    {
        DB::table('reminder')->where('jenis', 'sebelum')->delete();
        Schema::table('reminder', fn (Blueprint $t) => $t->dropColumn('menit_sebelum'));
        DB::statement("ALTER TABLE reminder MODIFY jenis ENUM('h_min_1','hari_h','terlambat') NOT NULL");
        Schema::table('pengaturan', fn (Blueprint $t) => $t->dropColumn('pengingat_sebelum'));
    }
};
