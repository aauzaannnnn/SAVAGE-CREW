<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Elektronik', 'Multimedia', 'Audio', 'Furnitur'] as $n) {
            Kategori::firstOrCreate(['nama' => $n]);
        }
        foreach (['Loker A1', 'Loker A2', 'Loker A3', 'Loker B1', 'Loker B2', 'Loker B3', 'Gudang'] as $n) {
            Lokasi::firstOrCreate(['nama' => $n]);
        }
        if (! Pengaturan::exists()) {
            Pengaturan::create(['templat_pesan' => Pengaturan::TEMPLAT_DEFAULT]);
        }
    }
}
