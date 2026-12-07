<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aset', 10)->unique();
            $table->string('nama');
            $table->foreignId('kategori_id')->constrained('kategori');
            $table->foreignId('lokasi_id')->constrained('lokasi');
            $table->enum('status', ['tersedia', 'dipinjam', 'perbaikan', 'tidak_aktif', 'didisposal'])->default('tersedia');
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->string('barcode_path')->nullable();
            $table->date('dicek_pada')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('peminjam', function (Blueprint $table) {
            $table->id();
            $table->string('kode_peminjam')->unique();
            $table->string('nama');
            $table->enum('jenis', ['mahasiswa', 'dosen'])->default('mahasiswa');
            $table->string('kelas')->nullable();
            $table->string('no_whatsapp');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjam');
        Schema::dropIfExists('aset');
        Schema::dropIfExists('lokasi');
        Schema::dropIfExists('kategori');
    }
};
