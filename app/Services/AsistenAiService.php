<?php

namespace App\Services;

use App\Models\Aset;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asisten AI bot Telegram memakai Gemini (function calling).
 * Gemini tidak mengakses database langsung: ia hanya bisa memanggil fungsi di bawah,
 * dan untuk penanya umum data identitas peminjam tidak pernah dikirim.
 */
class AsistenAiService
{
    private const MAKS_RIWAYAT = 12;   // pesan (user + bot) yang diingat per chat
    private const MAKS_PUTARAN = 4;    // batas panggilan fungsi berantai per pertanyaan

    public function siap(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function kunciRiwayat(string $chatId): string
    {
        return 'ai-riwayat:' . $chatId;
    }

    public function jawab(string $chatId, string $pertanyaan, bool $staff = false): string
    {
        if (! $this->siap()) {
            return $this->jawabTanpaAi($pertanyaan);
        }

        $riwayat = Cache::get($this->kunciRiwayat($chatId), []);
        $isi = array_merge($riwayat, [['role' => 'user', 'parts' => [['text' => mb_substr($pertanyaan, 0, 1000)]]]]);

        try {
            for ($putaran = 0; $putaran < self::MAKS_PUTARAN; $putaran++) {
                // Gemini kadang penuh (503/429): coba ulang 2x dengan jeda.
                $res = Http::timeout(45)
                    ->retry(3, 2000, fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && in_array($e->response->status(), [429, 500, 503]), throw: false)
                    ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/' . config('services.gemini.model') . ':generateContent', [
                        'systemInstruction' => ['parts' => [['text' => $this->instruksi($staff)]]],
                        'contents' => $isi,
                        'tools' => [['functionDeclarations' => $this->deklarasiFungsi($staff)]],
                        // Token "berpikir" ikut dihitung di maxOutputTokens, jadi beri ruang lega; thinking rendah biar cepat.
                        'generationConfig' => ['temperature' => 0.3, 'maxOutputTokens' => 8192, 'thinkingConfig' => ['thinkingLevel' => 'low']],
                    ]);

                if (! $res->successful()) {
                    throw new \RuntimeException('Gemini ' . $res->status() . ': ' . ($res->json('error.message') ?? $res->body()));
                }

                $konten = $res->json('candidates.0.content');
                $bagian = $konten['parts'] ?? [];
                $panggilan = array_values(array_filter($bagian, fn ($b) => isset($b['functionCall'])));

                if (! $panggilan) {
                    $teks = trim(implode('', array_map(fn ($b) => ($b['thought'] ?? false) ? '' : ($b['text'] ?? ''), $bagian)));
                    if ($teks === '') {
                        throw new \RuntimeException('Gemini tidak memberi jawaban (' . ($res->json('candidates.0.finishReason') ?? 'kosong') . ').');
                    }
                    $teks = $this->bersihkan($teks);
                    $this->simpanRiwayat($chatId, $riwayat, $pertanyaan, $teks);
                    return $teks;
                }

                // Jalankan fungsi yang diminta Gemini, lalu kirim hasilnya balik.
                // args kosong harus dikirim balik sebagai objek {}, bukan list [] (json PHP).
                $konten['parts'] = array_map(function ($b) {
                    if (isset($b['functionCall'])) {
                        $b['functionCall']['args'] = (object) ($b['functionCall']['args'] ?? []);
                    }
                    return $b;
                }, $bagian);
                $isi[] = $konten;
                $isi[] = ['role' => 'user', 'parts' => array_map(fn ($p) => ['functionResponse' => [
                    'name' => $p['functionCall']['name'],
                    'response' => ['hasil' => $this->jalankan($p['functionCall']['name'], $p['functionCall']['args'] ?? [], $staff)],
                ]], $panggilan)];
            }
            throw new \RuntimeException('Terlalu banyak panggilan fungsi.');
        } catch (\Throwable $e) {
            Log::warning('Asisten AI gagal: ' . $e->getMessage());
            return $this->jawabTanpaAi($pertanyaan) . "\n\n(Asisten AI sedang bermasalah, ini hasil pencarian biasa.)";
        }
    }

    private function instruksi(bool $staff): string
    {
        $set = Pengaturan::ambil();
        $sekarang = now()->locale('id')->translatedFormat('l, d F Y H:i');

        return <<<TXT
Kamu adalah asisten informasi aset milik Program Studi D3 Sistem Informasi Akuntansi (PAIS), menjawab lewat Telegram.
Sekarang: {$sekarang} WIB.

Tugasmu: memberi informasi barang/aset yang bisa dipinjam, ketersediaannya, dan kapan barang yang sedang dipinjam tersedia lagi.
Aturan:
- Selalu ambil data lewat fungsi yang tersedia. Jangan mengarang nama barang, jumlah, atau tanggal.
- Kalau barang sedang dipinjam, sebutkan sampai kapan (tanggal & jam deadline) dan bahwa barang itu bisa dipinjam lagi setelah dikembalikan. Kalau sudah lewat deadline, katakan barangnya terlambat dikembalikan sehingga belum pasti kapan tersedia.
- Barang berstatus perbaikan tidak bisa dipinjam.
- Kalau barang yang ditanya sedang tidak ada, tawarkan barang serupa yang tersedia kalau ada.
- Peminjaman TIDAK bisa dilakukan lewat bot. Peminjaman dilakukan langsung ke staff di Admin Prodi D3 SIA. Lama pinjam maksimal: {$set->lama_maks_teks}.
TXT
            . ($staff
                ? "\n- Penanya adalah staff prodi: kamu boleh menyebut nama dan NIM peminjam."
                : "\n- Jangan pernah menyebut atau menebak identitas peminjam (nama, NIM, kontak). Kamu memang tidak diberi data itu.")
            . <<<TXT

- Jawab dalam bahasa Indonesia yang ramah dan singkat. Teks biasa tanpa format markdown (tanpa **, #, atau tabel); boleh memakai daftar dengan tanda •.
- Tolak dengan sopan pertanyaan di luar urusan aset prodi.
TXT;
    }

    private function deklarasiFungsi(bool $staff): array
    {
        $fungsi = [
            [
                'name' => 'cari_aset',
                'description' => 'Cari aset/barang berdasarkan kata kunci nama, kode, atau kategori. Mengembalikan status ketersediaan; untuk barang yang dipinjam disertakan deadline pengembaliannya.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'kata_kunci' => ['type' => 'string', 'description' => 'Nama/jenis barang, kode aset, atau kategori, mis. "proyektor", "AST-0012", "kamera". Kosongkan untuk semua aset.'],
                        'hanya_tersedia' => ['type' => 'boolean', 'description' => 'true untuk hanya menampilkan yang bisa dipinjam sekarang.'],
                    ],
                ],
            ],
            [
                'name' => 'ringkasan_kategori',
                'description' => 'Jumlah aset per kategori: total, tersedia, dipinjam, perbaikan.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
        ];
        if ($staff) {
            $fungsi[] = [
                'name' => 'daftar_terlambat',
                'description' => '(Khusus staff) Daftar peminjaman yang lewat deadline beserta nama dan NIM peminjam.',
                'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
            ];
        }
        return $fungsi;
    }

    /** Eksekusi fungsi yang diminta Gemini. Hanya data yang dibutuhkan yang dikirim. */
    public function jalankan(string $nama, array $arg, bool $staff = false): array
    {
        return match ($nama) {
            'cari_aset' => $this->cariAset((string) ($arg['kata_kunci'] ?? ''), (bool) ($arg['hanya_tersedia'] ?? false), $staff),
            'ringkasan_kategori' => $this->ringkasanKategori(),
            'daftar_terlambat' => $staff ? $this->daftarTerlambat() : ['galat' => 'Tidak diizinkan.'],
            default => ['galat' => "Fungsi {$nama} tidak dikenal."],
        };
    }

    private function cariAset(string $kataKunci, bool $hanyaTersedia, bool $staff): array
    {
        $q = Aset::with(['kategori', 'lokasi'])->where('status', '!=', 'didisposal');
        $kata = array_filter(preg_split('/\s+/', mb_strtolower(trim($kataKunci))), fn ($k) => mb_strlen($k) >= 2);
        if ($kata) {
            $q->where(function ($w) use ($kata) {
                foreach ($kata as $k) {
                    $w->orWhere('nama', 'like', "%{$k}%")
                        ->orWhere('kode_aset', 'like', "%{$k}%")
                        ->orWhereHas('kategori', fn ($c) => $c->where('nama', 'like', "%{$k}%"));
                }
            });
        }
        if ($hanyaTersedia) {
            $q->where('status', 'tersedia');
        }

        $aset = $q->orderBy('nama')->limit(30)->get();
        $pinjam = Peminjaman::with('peminjam')->aktif()->whereIn('aset_id', $aset->pluck('id'))->get()->keyBy('aset_id');

        return [
            'jumlah' => $aset->count(),
            'aset' => $aset->map(function ($a) use ($pinjam, $staff) {
                $data = [
                    'kode' => $a->kode_aset,
                    'nama' => $a->nama,
                    'kategori' => $a->kategori->nama ?? null,
                    'lokasi' => $a->lokasi->nama ?? null,
                    'kondisi' => $a->kondisi_label,
                    'status' => $a->status_label,
                    'bisa_dipinjam_sekarang' => $a->status === 'tersedia',
                ];
                if ($p = $pinjam->get($a->id)) {
                    $data['dipinjam_sejak'] = tanggalIndo($p->tanggal_pinjam) . ($p->jam_pinjam ? ' ' . substr($p->jam_pinjam, 0, 5) : '');
                    $data['harus_kembali'] = $p->batas_teks;
                    $data['terlambat'] = $p->status_tampil === 'terlambat';
                    if ($staff) {
                        $data['peminjam'] = $p->peminjam->nama . ' (' . $p->peminjam->kode_peminjam . ')';
                    }
                }
                return $data;
            })->values()->all(),
        ];
    }

    private function ringkasanKategori(): array
    {
        return Kategori::with(['aset' => fn ($q) => $q->where('status', '!=', 'didisposal')])->get()
            ->map(fn ($k) => [
                'kategori' => $k->nama,
                'total' => $k->aset->count(),
                'tersedia' => $k->aset->where('status', 'tersedia')->count(),
                'dipinjam' => $k->aset->where('status', 'dipinjam')->count(),
                'perbaikan' => $k->aset->where('status', 'perbaikan')->count(),
            ])->filter(fn ($k) => $k['total'] > 0)->values()->all();
    }

    private function daftarTerlambat(): array
    {
        return Peminjaman::with('peminjam', 'aset')->terlambat()->orderByRaw(Peminjaman::SQL_BATAS)->get()
            ->map(fn ($p) => [
                'aset' => "{$p->aset->nama} ({$p->aset->kode_aset})",
                'peminjam' => "{$p->peminjam->nama} ({$p->peminjam->kode_peminjam})",
                'deadline' => $p->batas_teks,
                'terlambat' => $p->lama_telat,
            ])->all();
    }

    /** Cadangan kalau Gemini belum diatur / bermasalah: pencarian kata kunci biasa. */
    public function jawabTanpaAi(string $pertanyaan): string
    {
        $abaikan = ['ada', 'apa', 'yang', 'apakah', 'bisa', 'pinjam', 'dipinjam', 'minjem', 'kosong', 'tersedia', 'sampai', 'kapan', 'mau', 'dong', 'gak', 'nggak', 'tidak', 'saya', 'aku', 'kak', 'min', 'barang', 'aset', 'ini', 'itu', 'buat', 'untuk'];
        $kata = array_diff(preg_split('/[^\p{L}\p{N}-]+/u', mb_strtolower($pertanyaan)), $abaikan);
        $hasil = $this->cariAset(implode(' ', $kata), false, false);

        if (! $hasil['jumlah']) {
            return "Aku belum menemukan barang yang cocok. Coba sebut nama barangnya, misalnya \"proyektor\" atau \"kamera\", atau ketik /aset untuk melihat semua barang yang tersedia.";
        }
        $baris = array_map(function ($a) {
            $status = $a['bisa_dipinjam_sekarang'] ? '✅ tersedia'
                : (isset($a['harus_kembali'])
                    ? ($a['terlambat'] ? "⏳ dipinjam, seharusnya kembali {$a['harus_kembali']} (terlambat)" : "⏳ dipinjam sampai {$a['harus_kembali']}")
                    : "⛔ {$a['status']}");
            return "• {$a['nama']} ({$a['kode']}) — {$status}";
        }, array_slice($hasil['aset'], 0, 15));

        return "Hasil pencarian:\n" . implode("\n", $baris) . "\n\nPeminjaman dilakukan langsung ke staff di Admin Prodi D3 SIA.";
    }

    private function simpanRiwayat(string $chatId, array $riwayat, string $tanya, string $jawab): void
    {
        $riwayat[] = ['role' => 'user', 'parts' => [['text' => mb_substr($tanya, 0, 1000)]]];
        $riwayat[] = ['role' => 'model', 'parts' => [['text' => mb_substr($jawab, 0, 2000)]]];
        Cache::put($this->kunciRiwayat($chatId), array_slice($riwayat, -self::MAKS_RIWAYAT), now()->addHours(2));
    }

    /** Telegram dikirim sebagai teks biasa: buang sisa markdown. */
    private function bersihkan(string $teks): string
    {
        $teks = preg_replace('/\*\*(.+?)\*\*/s', '$1', $teks);
        $teks = preg_replace('/^#{1,6}\s*/m', '', $teks);
        return preg_replace('/^\s*[\*\-]\s+/m', '• ', $teks);
    }
}
