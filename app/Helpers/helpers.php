<?php

use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

if (! function_exists('kodeBerikutnya')) {
    /** BR-01: AST-0001, PJ-0001, DSP-001 */
    function kodeBerikutnya(string $prefix, string $tabel, string $kolom, int $panjang = 4): string
    {
        $terakhir = DB::table($tabel)
            ->where($kolom, 'like', $prefix . '-%')
            ->orderByRaw('CAST(SUBSTRING(' . $kolom . ', ' . (strlen($prefix) + 2) . ') AS UNSIGNED) DESC')
            ->value($kolom);

        $angka = $terakhir ? ((int) substr($terakhir, strlen($prefix) + 1)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $angka, $panjang, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('tanggalIndo')) {
    function tanggalIndo($tanggal, bool $pendek = false): string
    {
        if (! $tanggal) {
            return '-';
        }
        $tgl = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);
        return $tgl->locale('id')->translatedFormat($pendek ? 'd M Y' : 'd F Y');
    }
}

if (! function_exists('catatLog')) {
    /** BR-12 */
    function catatLog(string $aksi, string $keterangan, ?int $asetId = null): void
    {
        if (! Pengaturan::ambil()->catat_aktivitas) {
            return;
        }
        LogAktivitas::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'aset_id' => $asetId,
            'keterangan' => $keterangan,
            'created_at' => now(),
        ]);
    }
}

if (! function_exists('labelStatus')) {
    function labelStatus(?string $status): string
    {
        return [
            'tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'perbaikan' => 'Perbaikan',
            'tidak_aktif' => 'Tidak aktif', 'didisposal' => 'Didisposal',
            'baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat',
            'jatuh_tempo' => 'Jatuh tempo', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan',
            'terjadwal' => 'Terjadwal', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan',
            'tepat_waktu' => 'Tepat waktu', 'selesai' => 'Selesai',
        ][$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
    }
}
