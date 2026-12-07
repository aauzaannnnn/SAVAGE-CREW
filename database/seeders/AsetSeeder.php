<?php

namespace Database\Seeders;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Services\BarcodeService;
use Illuminate\Database\Seeder;

class AsetSeeder extends Seeder
{
    public function run(): void
    {
        $k = Kategori::pluck('id', 'nama');
        $l = Lokasi::pluck('id', 'nama');

        // [kode, nama, kategori, lokasi, kondisi, status]
        $data = [
            ['AST-0001', 'Laptop Asus VivoBook', 'Elektronik', 'Loker A1', 'baik', 'tersedia'],
            ['AST-0002', 'Monitor LG 24"', 'Elektronik', 'Loker A1', 'baik', 'tersedia'],
            ['AST-0003', 'Printer HP LaserJet', 'Elektronik', 'Loker A2', 'rusak_ringan', 'perbaikan'],
            ['AST-0004', 'Kursi Lipat', 'Furnitur', 'Gudang', 'baik', 'tersedia'],
            ['AST-0005', 'Meja Lipat', 'Furnitur', 'Gudang', 'rusak_berat', 'tidak_aktif'],
            ['AST-0006', 'Tripod Kamera', 'Multimedia', 'Loker B1', 'baik', 'tersedia'],
            ['AST-0007', 'Laptop Lenovo ThinkPad', 'Elektronik', 'Loker A1', 'baik', 'tersedia'],
            ['AST-0008', 'Kabel HDMI 5m', 'Elektronik', 'Loker A3', 'baik', 'tersedia'],
            ['AST-0009', 'Pointer Presentasi', 'Elektronik', 'Loker A3', 'baik', 'tersedia'],
            ['AST-0010', 'Headset Logitech', 'Audio', 'Loker B2', 'baik', 'tersedia'],
            ['AST-0011', 'Layar Proyektor', 'Multimedia', 'Gudang', 'rusak_ringan', 'perbaikan'],
            ['AST-0012', 'Proyektor Epson', 'Multimedia', 'Loker B1', 'baik', 'tersedia'],
            ['AST-0013', 'Stop Kontak', 'Elektronik', 'Loker A3', 'baik', 'tersedia'],
            ['AST-0014', 'Webcam Logitech', 'Multimedia', 'Loker B1', 'rusak_berat', 'tidak_aktif'],
            ['AST-0015', 'Mouse Wireless', 'Elektronik', 'Loker A2', 'baik', 'tersedia'],
            ['AST-0016', 'Keyboard Wireless', 'Elektronik', 'Loker A2', 'baik', 'tersedia'],
            ['AST-0019', 'Mikrofon Wireless', 'Audio', 'Loker B2', 'baik', 'tersedia'],
            ['AST-0022', 'Speaker Portable', 'Audio', 'Loker B3', 'baik', 'tersedia'],
            ['AST-0028', 'Tablet Samsung', 'Elektronik', 'Loker A1', 'baik', 'tersedia'],
            ['AST-0034', 'Kamera Canon EOS', 'Multimedia', 'Loker B1', 'baik', 'tersedia'],
        ];

        $barcode = app(BarcodeService::class);
        foreach ($data as $i => [$kode, $nama, $kat, $lok, $kondisi, $status]) {
            $aset = Aset::updateOrCreate(['kode_aset' => $kode], [
                'nama' => $nama,
                'kategori_id' => $k[$kat],
                'lokasi_id' => $l[$lok],
                'kondisi' => $kondisi,
                'status' => $status,
                'dicek_pada' => now()->subDays(20 - $i),
            ]);
            $aset->created_at = now()->subDays(60 - $i * 2);
            $aset->save();
            $barcode->simpan($aset);
        }
    }
}
