<?php

namespace App\Http\Controllers;

use App\Exports\LaporanPeminjamanExport;
use App\Models\Peminjaman;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public const JENIS = [
        'semua' => 'Semua peminjaman',
        'aktif' => 'Masih dipinjam',
        'terlambat' => 'Pengembalian terlambat',
        'rusak' => 'Kembali dalam kondisi rusak',
    ];

    private function periode(Request $request): array
    {
        $request->validate([
            'awal' => 'nullable|date',
            'akhir' => 'nullable|date|after_or_equal:awal',
            'jenis' => 'nullable|in:' . implode(',', array_keys(self::JENIS)),
        ], ['akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);

        $awal = $request->filled('awal') ? Carbon::parse($request->awal) : today()->startOfMonth();
        $akhir = $request->filled('akhir') ? Carbon::parse($request->akhir) : today();
        return [$awal->startOfDay(), $akhir->endOfDay(), $request->input('jenis', 'semua')];
    }

    private function data(Carbon $awal, Carbon $akhir, string $jenis)
    {
        $q = Peminjaman::with('peminjam', 'aset', 'pengembalian')
            ->whereBetween('tanggal_pinjam', [$awal->toDateString(), $akhir->toDateString()]);

        match ($jenis) {
            'aktif' => $q->where('status', 'dipinjam'),
            'terlambat' => $q->where(fn ($w) => $w->whereHas('pengembalian', fn ($k) => $k->where('ketepatan', 'terlambat'))
                ->orWhere(fn ($x) => $x->terlambat())),
            'rusak' => $q->whereHas('pengembalian', fn ($k) => $k->where('kondisi_kembali', '!=', 'baik')),
            default => null,
        };

        return $q->orderBy('tanggal_pinjam')->orderBy('id')->get();
    }

    private function ringkasan($data): array
    {
        return [
            'total' => $data->count(),
            'tepat' => $data->filter(fn ($p) => $p->pengembalian?->ketepatan === 'tepat_waktu')->count(),
            'terlambat' => $data->filter(fn ($p) => $p->pengembalian?->ketepatan === 'terlambat' || $p->status_tampil === 'terlambat')->count(),
            'aktif' => $data->where('status', 'dipinjam')->count(),
            'rusak' => $data->filter(fn ($p) => $p->pengembalian && $p->pengembalian->kondisi_kembali !== 'baik')->count(),
        ];
    }

    public function index(Request $request)
    {
        [$awal, $akhir, $jenis] = $this->periode($request);
        $data = $this->data($awal, $akhir, $jenis);

        // F-LAP-02: grafik per minggu dalam periode
        $minggu = [];
        $mulai = $awal->copy()->startOfWeek();
        $i = 1;
        while ($mulai->lte($akhir) && $i <= 8) {
            $selesai = $mulai->copy()->endOfWeek();
            $minggu[] = [
                'label' => 'Mg ' . $i++ . ' · ' . $mulai->translatedFormat('d M'),
                'pinjam' => Peminjaman::whereBetween('tanggal_pinjam', [$mulai->toDateString(), $selesai->toDateString()])->count(),
                'kembali' => \App\Models\Pengembalian::whereBetween('tanggal_dikembalikan', [$mulai->toDateString(), $selesai->toDateString()])->count(),
            ];
            $mulai->addWeek();
        }

        return view('laporan.index', [
            'awal' => $awal, 'akhir' => $akhir, 'jenis' => $jenis, 'daftarJenis' => self::JENIS,
            'data' => $data,
            'semua' => $request->boolean('semua'),
            'ringkasan' => $this->ringkasan($data),
            'minggu' => $minggu,
            'tertinggi' => max(1, collect($minggu)->flatMap(fn ($m) => [$m['pinjam'], $m['kembali']])->max() ?? 1),
        ]);
    }

    public function pdf(Request $request)
    {
        [$awal, $akhir, $jenis] = $this->periode($request);
        $data = $this->data($awal, $akhir, $jenis);

        return Pdf::loadView('laporan.pdf', [
            'awal' => $awal, 'akhir' => $akhir, 'jenisLabel' => self::JENIS[$jenis],
            'data' => $data, 'ringkasan' => $this->ringkasan($data),
        ])->setPaper('a4', 'landscape')
          ->download('Laporan-Peminjaman-' . $awal->format('Ymd') . '-' . $akhir->format('Ymd') . '.pdf');
    }

    public function excel(Request $request)
    {
        [$awal, $akhir, $jenis] = $this->periode($request);
        return Excel::download(
            new LaporanPeminjamanExport($this->data($awal, $akhir, $jenis)),
            'Laporan-Peminjaman-' . $awal->format('Ymd') . '-' . $akhir->format('Ymd') . '.xlsx'
        );
    }
}
