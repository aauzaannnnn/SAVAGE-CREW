<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeminjamanController extends Controller
{
    public function index()
    {
        return view('peminjaman.index', [
            'stat' => [
                'tersedia' => Aset::where('status', 'tersedia')->count(),
                'dipinjam' => Peminjaman::aktif()->count(),
                'jatuhTempo' => Peminjaman::jatuhTempoHariIni()->count(),
                'hariIni' => Peminjaman::whereDate('tanggal_pinjam', today())->count(),
            ],
            'aktif' => Peminjaman::with('peminjam', 'aset')->aktif()->orderByRaw(Peminjaman::SQL_BATAS)->get(),
            'maks' => Pengaturan::ambil()->maksHari(),
            'maksTeks' => Pengaturan::ambil()->lama_maks_teks,
            'kodeBerikut' => kodeBerikutnya('PJ', 'peminjaman', 'kode_pinjam', 4),
            'hariIniIso' => today()->toDateString(),
            'jamSekarang' => now()->format('H:i'),
        ]);
    }

    /** F-PJM-03/04/07: cari aset hasil scan */
    public function cariAset(string $kode)
    {
        $aset = Aset::with('kategori', 'lokasi')->where('kode_aset', Aset::kodeDariScan($kode))->first();

        if (! $aset) {
            return response()->json(['pesan' => "Kode {$kode} tidak terdaftar sebagai aset."], 404);
        }
        if ($aset->status !== 'tersedia') {
            return response()->json([
                'pesan' => "Aset {$aset->kode_aset} ({$aset->nama}) berstatus " . strtolower($aset->status_label) . ' sehingga tidak dapat dipinjam.',
            ], 422);
        }

        return response()->json([
            'id' => $aset->id,
            'kode_aset' => $aset->kode_aset,
            'nama' => $aset->nama,
            'kategori' => $aset->kategori->nama,
            'lokasi' => $aset->lokasi->nama,
            'kondisi' => $aset->kondisi,
            'kondisi_label' => $aset->kondisi_label,
        ]);
    }

    /** F-PJM-02 */
    public function cariPeminjam(string $kode)
    {
        $p = Peminjam::where('kode_peminjam', trim($kode))->first();
        return $p
            ? response()->json($p->only('kode_peminjam', 'nama', 'jenis', 'kelas', 'no_whatsapp', 'email'))
            : response()->json(['pesan' => 'Peminjam baru'], 404);
    }

    /** F-PJM-08, BR-03..06, BR-13 */
    public function store(Request $request, ReminderService $reminder)
    {
        $maks = Pengaturan::ambil()->maksHari();

        $data = $request->validate([
            'kode_peminjam' => 'required|string|max:30',
            'nama_peminjam' => 'required|string|max:255',
            'jenis' => 'nullable|in:mahasiswa,dosen',
            'aset_id' => 'required|exists:aset,id',
            'kode_scan' => 'required|string',
            'lama_hari' => "required|integer|min:1|max:{$maks}",
            'jam_pinjam' => 'required|date_format:H:i',
            'no_whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
            'email' => 'nullable|email:rfc|max:255',
        ], [
            'no_whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 atau 62, mis. 081234567890.',
            'lama_hari.max' => "Lama peminjaman maksimal {$maks} hari.",
            'aset_id.required' => 'Scan barcode aset terlebih dahulu.',
        ], [
            'kode_peminjam' => 'kode peminjam', 'nama_peminjam' => 'nama peminjam', 'lama_hari' => 'lama peminjaman', 'jam_pinjam' => 'jam pinjam',
        ]);

        try {
            $p = DB::transaction(function () use ($data, $reminder) {
                $aset = Aset::lockForUpdate()->findOrFail($data['aset_id']);

                if (Aset::kodeDariScan($data['kode_scan']) !== $aset->kode_aset) {
                    throw new \RuntimeException('Barcode tidak cocok dengan aset yang dipilih.');
                }
                if ($aset->status !== 'tersedia') {
                    throw new \RuntimeException("Aset {$aset->kode_aset} tidak berstatus tersedia.");
                }

                $peminjam = Peminjam::firstOrCreate(
                    ['kode_peminjam' => $data['kode_peminjam']],
                    [
                        'nama' => $data['nama_peminjam'],
                        'jenis' => $data['jenis'] ?? (strlen($data['kode_peminjam']) > 10 ? 'mahasiswa' : 'dosen'),
                    ]
                );
                // Kontak untuk tombol "Ingatkan": yang diisi menggantikan yang lama, yang kosong tidak menghapus.
                $kontak = array_filter([
                    'no_whatsapp' => isset($data['no_whatsapp']) ? preg_replace('/[\s\-]/', '', $data['no_whatsapp']) : null,
                    'email' => $data['email'] ?? null,
                ]);
                if ($kontak) {
                    $peminjam->update($kontak);
                }

                $tgl = today();
                $p = Peminjaman::create([
                    'kode_pinjam' => kodeBerikutnya('PJ', 'peminjaman', 'kode_pinjam', 4),
                    'peminjam_id' => $peminjam->id,
                    'aset_id' => $aset->id,
                    'user_id' => auth()->id(),
                    'tanggal_pinjam' => $tgl,
                    'jam_pinjam' => $data['jam_pinjam'],
                    'lama_hari' => $data['lama_hari'],
                    // Deadline: n hari kemudian pada jam yang sama dengan jam pinjam.
                    'tanggal_kembali' => $tgl->copy()->addDays((int) $data['lama_hari']),
                    'jam_kembali' => $data['jam_pinjam'],
                    'kondisi_pinjam' => $aset->kondisi,
                    'status' => 'dipinjam',
                ]);

                $aset->update(['status' => 'dipinjam']);
                $reminder->jadwalkan($p);
                catatLog('peminjaman', "{$aset->nama} ({$aset->kode_aset}) dipinjam oleh {$peminjam->nama}", $aset->id);

                return $p;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('gagal', $e->getMessage());
        }

        return redirect()->route('peminjaman.index')->with('pinjam_baru', $p->id);
    }
}
