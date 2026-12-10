<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use App\Services\BarcodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AsetController extends Controller
{
    public function __construct(private BarcodeService $barcode) {}

    public function index(Request $request)
    {
        $q = Aset::with('kategori', 'lokasi');

        // F-AST-03
        if ($cari = trim((string) $request->cari)) {
            $q->where(function ($w) use ($cari) {
                $w->where('kode_aset', 'like', "%{$cari}%")
                  ->orWhere('nama', 'like', "%{$cari}%")
                  ->orWhereHas('kategori', fn ($k) => $k->where('nama', 'like', "%{$cari}%"));
            });
        }
        $request->filled('kategori') && $q->where('kategori_id', $request->kategori);
        $request->filled('lokasi') && $q->where('lokasi_id', $request->lokasi);
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        } else {
            $q->aktif(); // BR-09: aset didisposal tidak tampil di daftar aktif
        }

        $status = Aset::selectRaw('status, COUNT(*) as jml')->groupBy('status')->pluck('jml', 'status');

        return view('aset.index', [
            'aset' => $q->orderBy('kode_aset')->paginate(10)->withQueryString(),
            'kategori' => Kategori::orderBy('nama')->get(),
            'lokasi' => Lokasi::orderBy('nama')->get(),
            'stat' => [
                'total' => Aset::aktif()->count(),
                'aktif' => ($status['tersedia'] ?? 0) + ($status['dipinjam'] ?? 0),
                'perawatan' => $status['perbaikan'] ?? 0,
                'disposal' => $status['didisposal'] ?? 0,
            ],
            'statusAset' => $status,
            'aktivitas' => LogAktivitas::with('aset')->latest('created_at')->take(4)->get(),
            'asetBaru' => session('aset_baru') ? Aset::with('kategori', 'lokasi')->find(session('aset_baru')) : null,
        ]);
    }

    /** F-AST-04, F-AST-05 */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori_id' => 'required|exists:kategori,id',
            'lokasi_id' => 'required|exists:lokasi,id',
        ], [], ['nama' => 'nama aset', 'kategori_id' => 'kategori', 'lokasi_id' => 'lokasi']);

        $aset = DB::transaction(function () use ($data) {
            $aset = Aset::create($data + [
                'kode_aset' => kodeBerikutnya('AST', 'aset', 'kode_aset', 4),
                'status' => 'tersedia',
                'kondisi' => 'baik',
                'dicek_pada' => today(),
            ]);
            catatLog('tambah_aset', "{$aset->nama} ({$aset->kode_aset}) ditambahkan", $aset->id);
            return $aset;
        });

        return redirect()->route('aset.index')->with('aset_baru', $aset->id);
    }

    /** JSON untuk dialog detail/edit */
    public function show(Aset $aset)
    {
        $aset->load('kategori', 'lokasi');
        return response()->json([
            'id' => $aset->id,
            'kode_aset' => $aset->kode_aset,
            'nama' => $aset->nama,
            'kategori_id' => $aset->kategori_id,
            'kategori' => $aset->kategori->nama,
            'lokasi_id' => $aset->lokasi_id,
            'lokasi' => $aset->lokasi->nama,
            'status' => $aset->status,
            'status_label' => $aset->status_label,
            'kondisi' => $aset->kondisi,
            'kondisi_label' => $aset->kondisi_label,
            'tanggal_input' => tanggalIndo($aset->created_at, true),
            'dicek_pada' => tanggalIndo($aset->dicek_pada, true),
            'ean8' => $aset->ean8,
            'barcode_svg' => $this->barcode->svg($aset->kode_aset),
            'url_update' => route('aset.update', $aset),
            'url_cetak' => route('aset.barcode.cetak', $aset),
            'url_png' => route('aset.barcode.png', $aset),
        ]);
    }

    /** F-AST-07: hanya nama & lokasi */
    public function update(Request $request, Aset $aset)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'lokasi_id' => 'required|exists:lokasi,id',
        ], [], ['nama' => 'nama aset', 'lokasi_id' => 'lokasi']);

        $aset->update($data);
        catatLog('ubah_aset', "{$aset->nama} ({$aset->kode_aset}) diperbarui", $aset->id);

        return back()->with('sukses', "Aset {$aset->kode_aset} berhasil diperbarui.");
    }

    /** F-AST-08, BR-10 */
    public function destroy(Aset $aset)
    {
        if ($aset->status === 'dipinjam') {
            return back()->with('gagal', "Aset {$aset->kode_aset} sedang dipinjam dan tidak boleh dihapus.");
        }
        catatLog('hapus_aset', "{$aset->nama} ({$aset->kode_aset}) dihapus", $aset->id);
        $aset->delete();

        return back()->with('sukses', "Aset {$aset->kode_aset} berhasil dihapus.");
    }

    public function barcode(Aset $aset)
    {
        return redirect()->route('aset.index')->with('aset_baru', $aset->id);
    }

    /** F-AST-06: unduh PNG */
    public function unduhBarcode(Aset $aset)
    {
        return response($this->barcode->png($aset->kode_aset), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="' . $aset->kode_aset . '.png"',
        ]);
    }

    /** F-AST-06: label siap cetak */
    public function cetakBarcode(Aset $aset)
    {
        $aset->load('kategori', 'lokasi');
        return view('aset.barcode', ['aset' => $aset, 'svg' => $this->barcode->svg($aset->kode_aset, 2, 50), 'jumlah' => 1]);
    }

    /** F-AST-06: simpan PNG ke storage lalu kembali ke daftar */
    public function simpanBarcode(Aset $aset)
    {
        $this->barcode->simpan($aset);
        return redirect()->route('aset.index')->with('sukses', "Barcode {$aset->kode_aset} tersimpan di storage.");
    }
}
