<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;

class DashboardController extends Controller
{
    public function index()
    {
        $aset = Aset::aktif();

        $stat = [
            'total' => (clone $aset)->count(),
            'dipinjam' => Peminjaman::aktif()->count(),
            'tersedia' => Aset::where('status', 'tersedia')->count(),
            'terlambat' => Peminjaman::terlambat()->count(),
        ];

        $kondisi = Aset::aktif()->selectRaw('kondisi, COUNT(*) as jml')->groupBy('kondisi')->pluck('jml', 'kondisi');
        $kondisi = ['baik' => $kondisi['baik'] ?? 0, 'rusak_ringan' => $kondisi['rusak_ringan'] ?? 0, 'rusak_berat' => $kondisi['rusak_berat'] ?? 0];

        return view('dashboard.index', [
            'stat' => $stat,
            'kondisi' => $kondisi,
            'totalKondisi' => max(1, array_sum($kondisi)),
            'terbaru' => Peminjaman::with('peminjam', 'aset')->latest('tanggal_pinjam')->latest('id')->take(5)->get(),
            'jatuhTempo' => Peminjaman::with('peminjam', 'aset')->aktif()->orderByRaw(Peminjaman::SQL_BATAS)->take(4)->get(),
            'asetTerbaru' => Aset::with('kategori', 'lokasi')->aktif()->latest()->take(5)->get(),
        ]);
    }
}
