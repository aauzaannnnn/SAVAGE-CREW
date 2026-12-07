<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #123F48; }
  .kepala { border-bottom: 2px solid #389378; padding-bottom: 6px; margin-bottom: 10px; }
  .kepala b { font-size: 15px; } .redup { color: #4F7A72; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #EDE6D8; text-align: left; padding: 6px 5px; }
  td { padding: 5px; border-bottom: 1px solid #EAE6DD; }
  .ringkas td { border: 0; padding: 2px 14px 2px 0; }
  .ringkas { width: auto; margin-bottom: 12px; }
</style>
</head>
<body>
<div class="kepala">
    <b>Laporan Peminjaman Aset — PAIS</b><br>
    <span class="redup">Program Studi D3 Sistem Informasi Akuntansi · {{ $jenisLabel }} · Periode {{ tanggalIndo($awal) }} s.d. {{ tanggalIndo($akhir) }}</span>
</div>
<table class="ringkas">
    <tr>
        <td>Total peminjaman: <b>{{ $ringkasan['total'] }}</b></td>
        <td>Tepat waktu: <b>{{ $ringkasan['tepat'] }}</b></td>
        <td>Terlambat: <b>{{ $ringkasan['terlambat'] }}</b></td>
        <td>Masih dipinjam: <b>{{ $ringkasan['aktif'] }}</b></td>
        <td>Rusak saat kembali: <b>{{ $ringkasan['rusak'] }}</b></td>
    </tr>
</table>
<table>
    <thead><tr><th>No</th><th>ID Pinjam</th><th>Peminjam</th><th>Aset</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Dikembalikan</th><th>Status</th><th>Kondisi Kembali</th></tr></thead>
    <tbody>
    @forelse($data as $i => $p)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $p->kode_pinjam }}</td>
            <td>{{ $p->peminjam->nama }}<br><span class="redup">{{ $p->peminjam->kode_peminjam }}</span></td>
            <td>{{ $p->aset->nama }}<br><span class="redup">{{ $p->aset->kode_aset }}</span></td>
            <td>{{ $p->tanggal_pinjam->format('d/m/Y') }}</td>
            <td>{{ $p->tanggal_kembali->format('d/m/Y') }}</td>
            <td>{{ $p->pengembalian?->tanggal_dikembalikan?->format('d/m/Y') ?? '-' }}</td>
            <td>{{ labelStatus($p->pengembalian ? $p->pengembalian->ketepatan : $p->status_tampil) }}</td>
            <td>{{ $p->pengembalian ? labelStatus($p->pengembalian->kondisi_kembali) : '-' }}</td>
        </tr>
    @empty
        <tr><td colspan="9" style="text-align:center">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="redup" style="margin-top:14px">Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB oleh {{ auth()->user()->name }}.</p>
</body>
</html>
