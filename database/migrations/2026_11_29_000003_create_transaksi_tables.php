<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $kondisi = ['baik', 'rusak_ringan', 'rusak_berat'];

        Schema::create('peminjaman', function (Blueprint $table) use ($kondisi) {
            $table->id();
            $table->string('kode_pinjam')->unique();
            $table->foreignId('peminjam_id')->constrained('peminjam');
            $table->foreignId('aset_id')->constrained('aset');
            $table->foreignId('user_id')->constrained('users');
            $table->date('tanggal_pinjam');
            $table->unsignedTinyInteger('lama_hari');
            $table->date('tanggal_kembali');
            $table->enum('kondisi_pinjam', $kondisi)->default('baik');
            $table->enum('status', ['dipinjam', 'dikembalikan'])->default('dipinjam');
            $table->timestamps();
        });

        Schema::create('pengembalian', function (Blueprint $table) use ($kondisi) {
            $table->id();
            $table->foreignId('peminjaman_id')->unique()->constrained('peminjaman');
            $table->date('tanggal_dikembalikan');
            $table->integer('hari_terlambat')->default(0);
            $table->enum('ketepatan', ['tepat_waktu', 'terlambat']);
            $table->enum('kondisi_kembali', $kondisi);
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::create('reminder', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->enum('jenis', ['h_min_1', 'hari_h', 'terlambat']);
            $table->dateTime('jadwal_kirim');
            $table->enum('status', ['terjadwal', 'terkirim', 'gagal', 'dibatalkan'])->default('terjadwal');
            $table->dateTime('dikirim_pada')->nullable();
            $table->text('respon')->nullable();
            $table->timestamps();
        });

        Schema::create('disposal', function (Blueprint $table) {
            $table->id();
            $table->string('kode_disposal')->unique();
            $table->foreignId('aset_id')->constrained('aset');
            $table->string('alasan');
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('lama_maks_pinjam')->default(7);
            $table->boolean('reminder_otomatis')->default(true);
            $table->boolean('reminder_h_min_1')->default(true);
            $table->boolean('reminder_hari_h')->default(true);
            $table->boolean('reminder_terlambat')->default(true);
            $table->time('jam_kirim')->default('07:00');
            $table->string('kanal')->default('whatsapp');
            $table->boolean('catat_aktivitas')->default(true);
            $table->text('templat_pesan');
            $table->timestamps();
        });

        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi');
            $table->foreignId('aset_id')->nullable()->constrained('aset')->nullOnDelete();
            $table->string('keterangan');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['log_aktivitas', 'pengaturan', 'disposal', 'reminder', 'pengembalian', 'peminjaman'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
