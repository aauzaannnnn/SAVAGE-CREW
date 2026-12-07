<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #123F48; margin: 0; }
  .kepala { border-bottom: 2px solid #389378; padding-bottom: 8px; margin-bottom: 14px; }
  .kepala b { font-size: 16px; } .kepala div { color: #4F7A72; }
  h2 { font-size: 13px; margin: 0 0 10px; }
  table { width: 100%; border-collapse: collapse; }
  td { padding: 5px 4px; border-bottom: 1px solid #EAE6DD; vertical-align: top; }
  td:first-child { color: #4F7A72; width: 38%; }
  .badge { padding: 2px 8px; border-radius: 10px; font-size: 9.5px; }
  .hijau { background: #D3EDE2; color: #2E7A63; } .merah { background: #FBE0D9; color: #D9442B; } .kuning { background: #FDF0D2; color: #9A6A06; }
  .ttd { margin-top: 30px; width: 100%; } .ttd td { border: 0; text-align: center; width: 50%; color: #123F48; }
  .kaki { margin-top: 18px; font-size: 9px; color: #8A8F8C; }
</style>
</head>
<body>
@php $p = $k->peminjaman; $warna = ['baik' => 'hijau', 'rusak_ringan' => 'kuning', 'rusak_berat' => 'merah']; @endphp
<div class="kepala">
    <b>PAIS — Bukti Pengembalian Aset</b>
    <div>Program Studi D3 Sistem Informasi Akuntansi</div>
</div>
<h2>{{ $p->kode_pinjam }}</h2>
<table>
    <tr><td>Peminjam</td><td>{{ $p->peminjam->nama }} ({{ $p->peminjam->kode_peminjam }})</td></tr>
    <tr><td>Aset</td><td>{{ $p->aset->nama }} — {{ $p->aset->kode_aset }}<br>{{ $p->aset->kategori->nama }}</td></tr>
    <tr><td>Tanggal pinjam</td><td>{{ tanggalIndo($p->tanggal_pinjam) }}</td></tr>
    <tr><td>Tanggal harus kembali</td><td>{{ tanggalIndo($p->tanggal_kembali) }}</td></tr>
    <tr><td>Tanggal dikembalikan</td><td>{{ tanggalIndo($k->tanggal_dikembalikan) }}</td></tr>
    <tr><td>Ketepatan</td><td><span class="badge {{ $k->ketepatan === 'terlambat' ? 'merah' : 'hijau' }}">{{ labelStatus($k->ketepatan) }}{{ $k->hari_terlambat ? ' · ' . $k->hari_terlambat . ' hari' : '' }}</span></td></tr>
    <tr><td>Kondisi saat dipinjam</td><td>{{ labelStatus($p->kondisi_pinjam) }}</td></tr>
    <tr><td>Kondisi saat kembali</td><td><span class="badge {{ $warna[$k->kondisi_kembali] }}">{{ labelStatus($k->kondisi_kembali) }}</span></td></tr>
    <tr><td>Catatan</td><td>{{ $k->catatan ?: '-' }}</td></tr>
</table>
<table class="ttd">
    <tr><td>Peminjam</td><td>Petugas</td></tr>
    <tr><td style="height:50px"></td><td></td></tr>
    <tr><td>( {{ $p->peminjam->nama }} )</td><td>( {{ $k->user->name }} )</td></tr>
</table>
<div class="kaki">Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB dari sistem PAIS.</div>
</body>
</html>
