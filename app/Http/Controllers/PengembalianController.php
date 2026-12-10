<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengembalianController extends Controller
{
    public function index()
    {
        return view('pengembalian.index', [
            'stat' => [
                'hariIni' => Pengembalian::whereDate('tanggal_dikembalikan', today())->count(),
                'belum' => Peminjaman::aktif()->count(),
                'terlambat' => Peminjaman::terlambat()->count(),
                'rusak' => Pengembalian::where('kondisi_kembali', '!=', 'baik')
                    ->whereMonth('tanggal_dikembalikan', now()->month)->whereYear('tanggal_dikembalikan', now()->year)->count(),
            ],
            'riwayat' => Pengembalian::with('peminjaman.aset', 'peminjaman.peminjam')->latest()->take(8)->get(),
            'baru' => session('kembali_baru') ? Pengembalian::with('peminjaman.aset', 'peminjaman.peminjam')->find(session('kembali_baru')) : null,
        ]);
    }

    /** F-KMB-02/03/04: cari peminjaman aktif dari kode aset hasil scan */
    public function cari(string $kode)
    {
        $kode = \App\Models\Aset::kodeDariScan($kode);
        $p = Peminjaman::with('aset', 'peminjam')->aktif()
            ->whereHas('aset', fn ($q) => $q->where('kode_aset', $kode))
            ->first();

        if (! $p) {
            return response()->json(['pesan' => "Kode {$kode} tidak cocok dengan peminjaman aktif mana pun."], 404);
        }

        return response()->json([
            'id' => $p->id,
            'kode_pinjam' => $p->kode_pinjam,
            'peminjam' => $p->peminjam->nama,
            'aset' => $p->aset->nama . ' (' . $p->aset->kode_aset . ')',
            'kode_aset' => $p->aset->kode_aset,
            'tanggal_pinjam' => tanggalIndo($p->tanggal_pinjam, true),
            'tanggal_kembali' => $p->batas_teks,
            'tanggal_dikembalikan' => tanggalIndo(today(), true),
            'hari_terlambat' => $p->hari_terlambat,
        ]);
    }

    /** F-KMB-06, BR-08, BR-11, BR-13 */
    public function store(Request $request)
    {
        $data = $request->validate([
            'peminjaman_id' => 'required|exists:peminjaman,id',
            'kode_scan' => 'required|string',
            'kondisi_kembali' => 'required|in:baik,rusak_ringan,rusak_berat',
            'catatan' => 'nullable|string|max:1000',
        ], ['peminjaman_id.required' => 'Scan barcode aset terlebih dahulu.', 'kondisi_kembali.required' => 'Pilih kondisi aset saat dikembalikan.']);

        try {
            $kembali = DB::transaction(function () use ($data) {
                $p = Peminjaman::with('aset', 'peminjam')->lockForUpdate()->findOrFail($data['peminjaman_id']);

                if ($p->status !== 'dipinjam') {
                    throw new \RuntimeException("Peminjaman {$p->kode_pinjam} sudah dikembalikan.");
                }
                if (\App\Models\Aset::kodeDariScan($data['kode_scan']) !== $p->aset->kode_aset) {
                    throw new \RuntimeException('Barcode tidak cocok dengan aset pada peminjaman ini.');
                }

                $telat = $p->hari_terlambat;
                $kembali = $p->pengembalian()->create([
                    'tanggal_dikembalikan' => today(),
                    'hari_terlambat' => $telat,
                    'ketepatan' => $telat > 0 ? 'terlambat' : 'tepat_waktu',
                    'kondisi_kembali' => $data['kondisi_kembali'],
                    'catatan' => $data['catatan'] ?? null,
                    'user_id' => auth()->id(),
                ]);

                $p->update(['status' => 'dikembalikan']);
                $p->aset->update([
                    'kondisi' => $data['kondisi_kembali'],
                    'status' => ['baik' => 'tersedia', 'rusak_ringan' => 'perbaikan', 'rusak_berat' => 'tidak_aktif'][$data['kondisi_kembali']],
                    'dicek_pada' => today(),
                ]);
                $p->reminder()->where('status', 'terjadwal')->update(['status' => 'dibatalkan']);

                catatLog('pengembalian', "{$p->aset->nama} ({$p->aset->kode_aset}) dikembalikan oleh {$p->peminjam->nama}", $p->aset_id);
                return $kembali;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('gagal', $e->getMessage());
        }

        return redirect()->route('pengembalian.index')->with('kembali_baru', $kembali->id);
    }

    /** F-KMB-07 */
    public function bukti(Pengembalian $pengembalian)
    {
        $pengembalian->load('peminjaman.aset.kategori', 'peminjaman.peminjam', 'user');
        return Pdf::loadView('pengembalian.bukti-pdf', ['k' => $pengembalian])
            ->setPaper('a5', 'portrait')
            ->stream('Bukti-' . $pengembalian->peminjaman->kode_pinjam . '.pdf');
    }
}
