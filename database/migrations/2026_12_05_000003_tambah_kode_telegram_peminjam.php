<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Kode acak untuk link t.me/<bot>?start=<kode>. Acak (bukan kode peminjam)
        // supaya orang lain tidak bisa menebak link lalu menautkan Telegram-nya ke peminjam lain.
        Schema::table('peminjam', function (Blueprint $t) {
            $t->string('telegram_kode', 32)->nullable()->unique()->after('telegram_chat_id');
        });

        foreach (DB::table('peminjam')->whereNull('telegram_kode')->pluck('id') as $id) {
            DB::table('peminjam')->where('id', $id)->update(['telegram_kode' => Str::random(20)]);
        }
    }

    public function down(): void
    {
        Schema::table('peminjam', function (Blueprint $t) {
            $t->dropUnique(['telegram_kode']);
            $t->dropColumn('telegram_kode');
        });
    }
};
