@extends('layouts.app')
@section('judul', 'Laporan')
@section('konten')
<x-page-header judul="Laporan" sub="Rekap peminjaman dan pengembalian aset per periode." />

@php $qs = ['jenis' => $jenis, 'awal' => $awal->toDateString(), 'akhir' => $akhir->toDateString()]; @endphp

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="report" /><div><h2>Buat Laporan</h2><p>Pilih jenis laporan dan periode.</p></div></div>
        <div class="deret-tombol">
            <a href="{{ route('laporan.pdf', $qs) }}" class="tombol tombol-bahaya"><x-icon name="download" /> Unduh PDF</a>
            <a href="{{ route('laporan.excel', $qs) }}" class="tombol tombol-utama"><x-icon name="download" /> Unduh Excel</a>
        </div>
    </div>
    @if($errors->any())
        <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
    @endif
    <form method="get" style="display:grid;grid-template-columns:1.4fr 1fr 1fr auto;gap:16px;align-items:end">
        <div class="field" style="margin:0"><label>Jenis laporan</label>
            <select name="jenis">@foreach($daftarJenis as $k => $l)<option value="{{ $k }}" @selected($jenis === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="field" style="margin:0"><label>Tanggal awal</label><input type="date" name="awal" value="{{ $awal->toDateString() }}"></div>
        <div class="field" style="margin:0"><label>Tanggal akhir</label><input type="date" name="akhir" value="{{ $akhir->toDateString() }}"></div>
        <button class="tombol tombol-utama" type="submit">Buat</button>
    </form>
</section>

<div class="grid-2-1 baris-grid">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="chart" /><div><h2>Peminjaman vs Pengembalian</h2><p>Jumlah transaksi per minggu dalam periode.</p></div></div>
        </div>
        <div class="grafik-batang">
            @foreach($minggu as $m)
                <div class="kelompok">
                    <div class="batang" style="height:{{ $m['pinjam'] / $tertinggi * 85 }}%;background:var(--hijau)"><span>{{ $m['pinjam'] }}</span></div>
                    <div class="batang" style="height:{{ $m['kembali'] / $tertinggi * 85 }}%;background:var(--kuning)"><span>{{ $m['kembali'] }}</span></div>
                </div>
            @endforeach
        </div>
        <div class="label-grafik">@foreach($minggu as $m)<span>{{ $m['label'] }}</span>@endforeach</div>
        <div class="legenda-baris">
            <span class="titik-teks" style="--warna:var(--hijau)">Peminjaman</span>
            <span class="titik-teks" style="--warna:var(--kuning)">Pengembalian</span>
        </div>
    </section>

    <section class="kartu ringkasan-periode">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="clipboard" /><div><h2>Ringkasan Periode</h2><p>{{ tanggalIndo($awal, true) }} – {{ tanggalIndo($akhir, true) }}</p></div></div>
        </div>
        <div class="baris"><span>Total peminjaman</span><b>{{ $ringkasan['total'] }}</b></div>
        <div class="baris"><span class="titik-teks" style="--warna:var(--hijau)">Tepat waktu</span><b>{{ $ringkasan['tepat'] }}</b></div>
        <div class="baris"><span class="titik-teks" style="--warna:var(--merah)">Terlambat</span><b>{{ $ringkasan['terlambat'] }}</b></div>
        <div class="baris"><span class="titik-teks" style="--warna:var(--biru)">Masih dipinjam</span><b>{{ $ringkasan['aktif'] }}</b></div>
        <div class="baris"><span class="titik-teks" style="--warna:var(--kuning)">Rusak saat kembali</span><b>{{ $ringkasan['rusak'] }}</b></div>
    </section>
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="layers" /><div><h2>Pratinjau Laporan</h2><p>{{ $daftarJenis[$jenis] }} · {{ $data->count() }} data</p></div></div>
        @if(!$semua && $data->count() > 5)
            <a href="{{ route('laporan.index', $qs + ['semua' => 1]) }}" class="tautan">Lihat semua</a>
        @endif
    </div>
    <div class="tabel-wadah">
    <table class="tabel">
        <thead><tr><th>ID Pinjam</th><th>Peminjam</th><th>Aset</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Dikembalikan</th><th>Status</th><th>Kondisi</th></tr></thead>
        <tbody>
        @forelse($semua ? $data : $data->take(5) as $p)
            <tr>
                <td class="kode">{{ $p->kode_pinjam }}</td>
                <td>{{ $p->peminjam->nama }}</td>
                <td>{{ $p->aset->nama }}<span class="sub">{{ $p->aset->kode_aset }}</span></td>
                <td class="redup">{{ tanggalIndo($p->tanggal_pinjam, true) }}</td>
                <td class="redup">{{ $p->batas_teks }}</td>
                <td class="redup">{{ $p->pengembalian ? tanggalIndo($p->pengembalian->tanggal_dikembalikan, true) : '-' }}</td>
                <td><x-badge :status="$p->pengembalian ? $p->pengembalian->ketepatan : $p->status_tampil" /></td>
                <td>@if($p->pengembalian)<x-badge :status="$p->pengembalian->kondisi_kembali" />@else<span class="redup">-</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="tabel-kosong">Tidak ada data pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
@endsection
