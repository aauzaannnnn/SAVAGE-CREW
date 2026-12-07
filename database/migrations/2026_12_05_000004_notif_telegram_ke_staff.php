<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Notifikasi tidak lagi dikirim ke peminjam, tapi ke Telegram staff prodi:
 * - peminjaman punya jam pinjam & jam kembali (deadline = tanggal kembali + jam yang sama dengan jam pinjam);
 * - pengaturan menyimpan chat Telegram staff;
 * - tiap peminjaman aktif cukup punya satu notifikasi "terlambat" yang dikirim begitu lewat deadline.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->time('jam_pinjam')->nullable()->after('tanggal_pinjam');
            $t->time('jam_kembali')->nullable()->after('tanggal_kembali');
        });
        DB::table('peminjaman')->update([
            'jam_pinjam' => DB::raw('TIME(created_at)'),
            'jam_kembali' => DB::raw('TIME(created_at)'),
        ]);

        Schema::table('pengaturan', function (Blueprint $t) {
            $t->string('telegram_staff_chat_id', 50)->nullable();
            $t->string('telegram_staff_nama')->nullable();
            $t->string('telegram_staff_kode', 32)->nullable();
            $t->date('rekap_terakhir')->nullable();
        });
        DB::table('pengaturan')->update(['telegram_staff_kode' => Str::random(20), 'kanal_telegram' => true, 'kanal_email' => false]);

        Schema::table('peminjam', function (Blueprint $t) {
            $t->dropUnique(['telegram_kode']);
            $t->dropColumn('telegram_kode');
        });

        // Reminder lama ke peminjam dihentikan, diganti satu notifikasi telat per peminjaman aktif.
        DB::table('reminder')->where('status', 'terjadwal')->update([
            'status' => 'dibatalkan',
            'respon' => 'Diganti notifikasi telat ke staff prodi.',
            'updated_at' => now(),
        ]);
        foreach (DB::table('peminjaman')->where('status', 'dipinjam')->get() as $p) {
            $batas = Carbon::parse(substr($p->tanggal_kembali, 0, 10) . ' ' . $p->jam_kembali);
            // Yang sudah telat sebelum fitur ini ada masuk rekap pagi saja, supaya staff tidak dibanjiri pesan.
            if ($batas->isFuture()) {
                DB::table('reminder')->insert([
                    'peminjaman_id' => $p->id,
                    'jenis' => 'terlambat',
                    'kanal' => 'telegram',
                    'jadwal_kirim' => $batas->copy()->addMinute(),
                    'status' => 'terjadwal',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('peminjam', function (Blueprint $t) {
            $t->string('telegram_kode', 32)->nullable()->unique();
        });
        Schema::table('pengaturan', function (Blueprint $t) {
            $t->dropColumn(['telegram_staff_chat_id', 'telegram_staff_nama', 'telegram_staff_kode', 'rekap_terakhir']);
        });
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->dropColumn(['jam_pinjam', 'jam_kembali']);
        });
    }
};
