<?php

namespace App\Services;

use App\Models\Aset;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;

/** BR-02: isi barcode = kode_aset, Code 128 */
class BarcodeService
{
    public function svg(string $kode, int $lebar = 2, int $tinggi = 70): string
    {
        return (new BarcodeGeneratorSVG())->getBarcode($kode, BarcodeGeneratorSVG::TYPE_CODE_128, $lebar, $tinggi, '#123F48');
    }

    public function png(string $kode, int $lebar = 3, int $tinggi = 90): string
    {
        return (new BarcodeGeneratorPNG())->getBarcode($kode, BarcodeGeneratorPNG::TYPE_CODE_128, $lebar, $tinggi);
    }

    /** Simpan PNG ke storage/app/public/barcode dan catat path-nya di aset. */
    public function simpan(Aset $aset): string
    {
        $path = 'barcode/' . $aset->kode_aset . '.png';
        Storage::disk('public')->put($path, $this->png($aset->kode_aset));
        $aset->update(['barcode_path' => $path]);
        return $path;
    }
}
