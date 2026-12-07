@extends('layouts.app')
@section('judul', 'Dashboard')
@section('konten')
<x-page-header judul="Dashboard" sub="Ringkasan peminjaman, pengembalian, dan kondisi aset prodi hari ini." />

<div class="grid-stat">
    <x-stat-card ikon="box" judul="Total Aset" :angka="$stat['total']" keterangan="Seluruh aset terdaftar" warna="hijau" :href="route('aset.index')" />
    <x-stat-card ikon="user" judul="Sedang Dipinjam" :angka="$stat['dipinjam']" keterangan="Belum dikembalikan" warna="merah" :href="route('peminjaman.index')" />
    <x-stat-card ikon="clock" judul="Aset Tersedia" :angka="$stat['tersedia']" keterangan="Siap dipinjam" warna="hijau" :href="route('aset.index', ['status' => 'tersedia'])" />
    <x-stat-card ikon="alert" judul="Terlambat Kembali" :angka="$stat['terlambat']" keterangan="Staff dikabari via Telegram" warna="merah" :href="route('reminder.index', ['tab' => 'terlambat'])" />
</div>

<div class="grid-2-1 baris-grid">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="bag" /><div><h2>Peminjaman Terbaru</h2><p>Aset yang baru dipinjam melalui scan barcode.</p></div></div>
            <a href="{{ route('peminjaman.index') }}" class="tautan">Lihat semua <x-icon name="arrow-right" style="width:16px" /></a>
        </div>
        <div class="tabel-wadah">
        <table class="tabel ringan">
            <thead><tr><th>Peminjam</th><th>Aset</th><th>Tgl Pinjam</th><th>Lama</th><th>Status</th><th>Tgl Kembali</th></tr></thead>
            <tbody>
            @forelse($terbaru as $p)
                <tr>
                    <td><b>{{ $p->peminjam->nama }}</b><span class="sub">{{ ucfirst($p->peminjam->jenis) }}{{ $p->peminjam->kelas ? ' · ' . $p->peminjam->kelas : '' }}</span></td>
                    <td><b>{{ $p->aset->nama }}</b><span class="sub">{{ $p->aset->kode_aset }}</span></td>
                    <td>{{ tanggalIndo($p->tanggal_pinjam, true) }}</td>
                    <td>{{ $p->lama_hari }} hari</td>
                    <td><x-badge :status="$p->status_tampil" /></td>
                    <td>{{ $p->batas_teks }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tabel-kosong">Belum ada peminjaman.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="box" /><div><h2>Kondisi Aset</h2><p>Jumlah aset berdasarkan kondisi terakhir.</p></div></div>
        </div>
        <div class="bar-proporsi">
            <span style="width:{{ $kondisi['baik'] / $totalKondisi * 100 }}%;background:var(--hijau)"></span>
            <span style="width:{{ $kondisi['rusak_ringan'] / $totalKondisi * 100 }}%;background:var(--kuning)"></span>
            <span style="width:{{ $kondisi['rusak_berat'] / $totalKondisi * 100 }}%;background:var(--merah)"></span>
        </div>
        <div class="daftar-kondisi">
            <div class="item"><span class="bulat" style="background:var(--hijau)"></span><div><b>Baik</b><small>Siap dipinjam</small></div><span class="angka">{{ $kondisi['baik'] }}</span></div>
            <div class="item"><span class="bulat" style="background:var(--kuning)"></span><div><b>Rusak ringan</b><small>Perlu perbaikan</small></div><span class="angka">{{ $kondisi['rusak_ringan'] }}</span></div>
            <div class="item"><span class="bulat" style="background:var(--merah)"></span><div><b>Rusak berat</b><small>Siap disposal</small></div><span class="angka">{{ $kondisi['rusak_berat'] }}</span></div>
        </div>
        <a href="{{ route('disposal.index', ['kondisi' => 'rusak_berat']) }}" class="tombol tombol-peringatan mt-24">
            <x-icon name="clock" /> Tinjau aset siap disposal <x-icon name="arrow-right" />
        </a>
    </section>
</div>

<div class="grid-1-15">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="clock" /><div><h2>Jatuh Tempo</h2><p>Lewat deadline, bot Telegram otomatis mengabari staff.</p></div></div>
        </div>
        <div class="daftar-reminder">
        @forelse($jatuhTempo as $p)
            @php
                $sisa = (int) today()->diffInDays($p->tanggal_kembali, false);
                [$kelas, $teks] = match (true) {
                    $p->status_tampil === 'terlambat' => ['merah', 'Telat ' . $p->lama_telat],
                    $sisa < 0 => ['merah', 'Terlambat'],
                    $sisa === 0 => ['kuning', 'Hari ini ' . substr((string) $p->jam_kembali, 0, 5)],
                    $sisa === 1 => ['kuning', 'Besok'],
                    default => ['biru', $sisa . ' hari lagi'],
                };
            @endphp
            <div class="item">
                <span class="ikon-kotak bg-{{ $kelas }}"><x-icon name="clock" /></span>
                <div><b>{{ $p->aset->nama }}</b><small>{{ $p->peminjam->nama }} · kembali {{ $p->batas_teks }}</small></div>
                <span class="kanan teks-{{ $kelas }}">{{ $teks }}</span>
            </div>
        @empty
            <p class="redup">Tidak ada aset yang sedang dipinjam.</p>
        @endforelse
        </div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="box" /><div><h2>Master Data Aset</h2><p>Status ketersediaan dan indikator kondisi tiap aset.</p></div></div>
            <a href="{{ route('aset.index', ['tambah' => 1]) }}" class="tombol tombol-sekunder" style="height:38px"><x-icon name="plus" /> Tambah Aset</a>
        </div>
        <table class="tabel ringan">
            <thead><tr><th>ID Aset</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Kondisi</th></tr></thead>
            <tbody>
            @foreach($asetTerbaru as $a)
                <tr style="height:40px">
                    <td class="kode">{{ $a->kode_aset }}</td>
                    <td><b>{{ $a->nama }}</b></td>
                    <td class="redup">{{ $a->kategori->nama }}</td>
                    <td class="redup">{{ $a->lokasi->nama }}</td>
                    <td><x-badge :status="$a->status" /></td>
                    <td><span class="titik-teks redup" style="--warna:var(--{{ ['baik' => 'hijau', 'rusak_ringan' => 'kuning', 'rusak_berat' => 'merah'][$a->kondisi] }})">{{ $a->kondisi_label }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
</div>
@endsection
