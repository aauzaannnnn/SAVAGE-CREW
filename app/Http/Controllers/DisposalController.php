<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Disposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisposalController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('kondisi');
        $q = Aset::with('kategori', 'lokasi')->aktif();
        if (in_array($tab, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
            $q->where('kondisi', $tab);
        }

        $kondisi = Aset::aktif()->selectRaw('kondisi, COUNT(*) as jml')->groupBy('kondisi')->pluck('jml', 'kondisi');

        return view('disposal.index', [
            'stat' => [
                'baik' => $kondisi['baik'] ?? 0,
                'ringan' => $kondisi['rusak_ringan'] ?? 0,
                'berat' => $kondisi['rusak_berat'] ?? 0,
                'disposal' => Aset::where('status', 'didisposal')->count(),
            ],
            'aset' => $q->orderByRaw("FIELD(kondisi, 'rusak_berat', 'rusak_ringan', 'baik')")->orderBy('kode_aset')->paginate(8)->withQueryString(),
            'tab' => $tab,
            'riwayat' => Disposal::with('aset')->latest()->take(6)->get(),
            'alasan' => Disposal::ALASAN,
            'kodeBerikut' => kodeBerikutnya('DSP', 'disposal', 'kode_disposal', 3),
            'baru' => session('disposal_baru') ? Disposal::with('aset')->find(session('disposal_baru')) : null,
        ]);
    }

    /** F-DSP-03: tombol Cek */
    public function cek(string $kode)
    {
        $aset = Aset::with('kategori', 'lokasi')->where('kode_aset', Aset::kodeDariScan($kode))->first();
        if (! $aset) {
            return response()->json(['pesan' => "Aset {$kode} tidak ditemukan."], 404);
        }

        $boleh = $aset->kondisi === 'rusak_berat' && ! in_array($aset->status, ['dipinjam', 'didisposal'], true);
        $alasan = match (true) {
            $aset->status === 'didisposal' => 'Aset ini sudah didisposal.',
            $aset->status === 'dipinjam' => 'Aset sedang dipinjam dan tidak boleh didisposal.',
            $aset->kondisi !== 'rusak_berat' => 'Hanya aset dengan kondisi rusak berat yang boleh didisposal.',
            default => null,
        };

        return response()->json([
            'id' => $aset->id,
            'kode_aset' => $aset->kode_aset,
            'nama' => $aset->nama,
            'kategori' => $aset->kategori->nama,
            'lokasi' => $aset->lokasi->nama,
            'kondisi' => $aset->kondisi,
            'kondisi_label' => $aset->kondisi_label,
            'boleh' => $boleh,
            'pesan' => $alasan,
        ]);
    }

    /** F-DSP-04, BR-09, BR-10, BR-13 */
    public function store(Request $request)
    {
        $data = $request->validate([
            'aset_id' => 'required|exists:aset,id',
            'alasan' => 'required|string|max:255',
            'tanggal' => 'required|date|before_or_equal:today',
            'keterangan' => 'nullable|string|max:1000',
        ], ['aset_id.required' => 'Cek ID aset terlebih dahulu.', 'tanggal.before_or_equal' => 'Tanggal disposal tidak boleh di masa depan.']);

        try {
            $d = DB::transaction(function () use ($data) {
                $aset = Aset::lockForUpdate()->findOrFail($data['aset_id']);
                if ($aset->kondisi !== 'rusak_berat') {
                    throw new \RuntimeException('Hanya aset rusak berat yang boleh didisposal.');
                }
                if (in_array($aset->status, ['dipinjam', 'didisposal'], true)) {
                    throw new \RuntimeException("Aset {$aset->kode_aset} tidak dapat didisposal (status: {$aset->status_label}).");
                }

                $d = Disposal::create($data + [
                    'kode_disposal' => kodeBerikutnya('DSP', 'disposal', 'kode_disposal', 3),
                    'user_id' => auth()->id(),
                ]);
                $aset->update(['status' => 'didisposal']);
                catatLog('disposal', "{$aset->nama} ({$aset->kode_aset}) didisposal: {$data['alasan']}", $aset->id);
                return $d;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('gagal', $e->getMessage());
        }

        return redirect()->route('disposal.index')->with('disposal_baru', $d->id);
    }
}
