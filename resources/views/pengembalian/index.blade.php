@extends('layouts.app')
@section('judul', 'Pengembalian')
@section('konten')
<x-page-header judul="Pengembalian" sub="Scan barcode aset yang dikembalikan, cek data otomatis, lalu catat kondisinya." />

<div class="grid-stat">
    <x-stat-card ikon="undo" judul="Dikembalikan Hari Ini" :angka="$stat['hariIni']" :keterangan="tanggalIndo(today(), true)" warna="hijau" />
    <x-stat-card ikon="clock" judul="Belum Dikembalikan" :angka="$stat['belum']" keterangan="Masih dipinjam" warna="kuning" />
    <x-stat-card ikon="alert" judul="Terlambat" :angka="$stat['terlambat']" keterangan="Lewat tanggal kembali" warna="merah" />
    <x-stat-card ikon="wrench" judul="Kembali Rusak" :angka="$stat['rusak']" keterangan="Bulan ini" warna="merah" />
</div>

@if($errors->any())
    <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
@endif

<div class="grid-1-15 baris-grid">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="scan" /><div><h2>Scan Barcode Aset</h2><p>Scan aset yang dikembalikan peminjam.</p></div></div>
        </div>
        <div class="kotak-scan" id="kotak-scan">
            <div id="pembaca"></div>
            <div class="placeholder bingkai"><span class="garis-barcode"></span></div>
            <span class="placeholder">Arahkan barcode aset ke kamera</span>
            <button type="button" class="tombol tombol-sekunder tombol-kamera">Nyalakan kamera</button>
        </div>
        <div class="field mt-16">
            <label for="input-kode">Atau ketik kode barcode</label>
            <div class="input-tombol">
                <input id="input-kode" class="input" placeholder="AST-0000" value="{{ old('kode_scan') }}" autofocus>
                <button type="button" class="tombol tombol-sekunder" id="tombol-cari"><x-icon name="search" /> Cari</button>
            </div>
        </div>
        <div class="alert alert-sukses" id="alert-cocok" hidden><x-icon name="check" /><span></span></div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="undo" /><div><h2>Detail Pengembalian</h2><p>Data peminjaman terisi otomatis setelah barcode di-scan.</p></div></div>
            <span class="kecil redup">Terisi otomatis setelah scan</span>
        </div>
        <form method="post" action="{{ route('pengembalian.store') }}" id="form-kembali">
            @csrf
            <input type="hidden" name="peminjaman_id" id="peminjaman_id" value="{{ old('peminjaman_id') }}">
            <input type="hidden" name="kode_scan" id="kode_scan" value="{{ old('kode_scan') }}">

            <div class="detail-grid">
                <div>
                    <div class="baris"><span>ID Pinjam</span><span id="d-kode">-</span></div>
                    <div class="baris"><span>Peminjam</span><span id="d-peminjam">-</span></div>
                    <div class="baris"><span>Aset</span><span id="d-aset">-</span></div>
                </div>
                <div>
                    <div class="baris"><span>Tgl pinjam</span><span id="d-pinjam">-</span></div>
                    <div class="baris"><span>Tgl kembali</span><span id="d-kembali">-</span></div>
                    <div class="baris"><span>Dikembalikan</span><span id="d-dikembalikan">-</span></div>
                </div>
            </div>
            <div class="alert alert-bahaya" id="alert-telat" hidden><x-icon name="alert" /><span></span></div>
            <div class="alert alert-sukses" id="alert-tepat" hidden><x-icon name="check" /><span>Dikembalikan tepat waktu.</span></div>

            <div class="label" style="margin-bottom:10px">Kondisi aset saat dikembalikan</div>
            <div class="pilihan-kondisi">
                <label><input type="radio" name="kondisi_kembali" value="baik" @checked(old('kondisi_kembali', 'baik') === 'baik')><b class="titik-teks" style="--warna:var(--hijau)">Baik</b><small>Langsung tersedia lagi</small></label>
                <label><input type="radio" name="kondisi_kembali" value="rusak_ringan" @checked(old('kondisi_kembali') === 'rusak_ringan')><b class="titik-teks" style="--warna:var(--kuning)">Rusak ringan</b><small>Masuk perbaikan</small></label>
                <label><input type="radio" name="kondisi_kembali" value="rusak_berat" @checked(old('kondisi_kembali') === 'rusak_berat')><b class="titik-teks" style="--warna:var(--merah)">Rusak berat</b><small>Diusulkan disposal</small></label>
            </div>
            <div class="field"><label for="catatan">Catatan kondisi</label><textarea id="catatan" name="catatan" placeholder="mis. Fisik lengkap, kabel charger ikut dikembalikan.">{{ old('catatan') }}</textarea></div>
            <div class="deret-tombol">
                <button type="submit" class="tombol tombol-utama" id="tombol-simpan" disabled><x-icon name="check" /> Konfirmasi Pengembalian</button>
            </div>
        </form>
    </section>
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="clock" /><div><h2>Riwayat Pengembalian</h2><p>Aset yang sudah diterima kembali.</p></div></div>
        <a href="{{ route('laporan.index') }}" class="tautan">Lihat laporan</a>
    </div>
    <div class="tabel-wadah">
    <table class="tabel">
        <thead><tr><th>Waktu</th><th>Aset</th><th>Peminjam</th><th>Ketepatan</th><th>Kondisi</th><th>Bukti</th></tr></thead>
        <tbody>
        @forelse($riwayat as $k)
            <tr>
                <td class="redup">{{ $k->created_at->translatedFormat('d M Y') }} · {{ $k->created_at->format('H:i') }}</td>
                <td>{{ $k->peminjaman->aset->nama }}<span class="sub">{{ $k->peminjaman->aset->kode_aset }}</span></td>
                <td class="redup">{{ $k->peminjaman->peminjam->nama }}</td>
                <td><x-badge :status="$k->ketepatan" />@if($k->hari_terlambat)<span class="sub">{{ $k->hari_terlambat }} hari</span>@endif</td>
                <td><x-badge :status="$k->kondisi_kembali" /></td>
                <td><a href="{{ route('pengembalian.bukti', $k) }}" target="_blank" class="tombol-ikon" title="Cetak bukti"><x-icon name="printer" /></a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="tabel-kosong">Belum ada pengembalian.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
@endsection

@push('dialog')
<x-dialog id="dlg-tidak-cocok" jenis="peringatan" ukuran="sempit tengah">
    <div class="dialog-ikon bg-merah"><x-icon name="alert" /></div>
    <h3 style="font-size:22px">Barcode tidak cocok</h3>
    <p class="redup mt-8" id="pesan-tidak-cocok"></p>
    <div class="dialog-kaki">
        <button type="button" class="tombol tombol-sekunder" data-tutup>Batal</button>
        <button type="button" class="tombol tombol-bahaya" id="tombol-scan-ulang"><x-icon name="scan" /> Scan ulang</button>
    </div>
</x-dialog>

@if($baru)
<x-dialog id="dlg-berhasil" :buka="true" ukuran="sempit tengah">
    <div class="dialog-ikon bg-hijau"><x-icon name="check" /></div>
    <h3 style="font-size:22px">Pengembalian berhasil</h3>
    <p class="redup mt-8">{{ $baru->peminjaman->aset->nama }} ({{ $baru->peminjaman->aset->kode_aset }}) diterima dari {{ $baru->peminjaman->peminjam->nama }}.</p>
    <dl class="daftar-detail mt-16" style="text-align:left">
        <dt>Ketepatan</dt><dd>{{ labelStatus($baru->ketepatan) }}{{ $baru->hari_terlambat ? ' (' . $baru->hari_terlambat . ' hari)' : '' }}</dd>
        <dt>Kondisi</dt><dd>{{ labelStatus($baru->kondisi_kembali) }}</dd>
        <dt>Status aset</dt><dd>{{ $baru->peminjaman->aset->status_label }}</dd>
    </dl>
    <div class="dialog-kaki">
        <a href="{{ route('pengembalian.bukti', $baru) }}" target="_blank" class="tombol tombol-sekunder"><x-icon name="printer" /> Cetak Bukti</a>
        <button type="button" class="tombol tombol-utama" data-tutup>Selesai</button>
    </div>
</x-dialog>
@endif
@endpush

@push('script')
<script src="{{ asset('js/vendor/html5-qrcode.min.js') }}"></script>
<script>
(function () {
  const url = @json(url('/scan/pengembalian')) + '/';
  const $ = (id) => document.getElementById(id);

  function kosongkan() {
    ['d-kode', 'd-peminjam', 'd-aset', 'd-pinjam', 'd-kembali', 'd-dikembalikan'].forEach((i) => ($(i).textContent = '-'));
    $('peminjaman_id').value = '';
    $('kode_scan').value = '';
    $('alert-telat').hidden = $('alert-tepat').hidden = $('alert-cocok').hidden = true;
    $('tombol-simpan').disabled = true;
  }

  async function prosesKode(kode) {
    const r = await PAIS.ambil(url + encodeURIComponent(kode));
    if (!r.ok) {
      kosongkan();
      $('pesan-tidak-cocok').textContent = r.data.pesan || 'Kode tidak dikenali.';
      PAIS.buka('dlg-tidak-cocok');
      return;
    }
    const p = r.data;
    $('peminjaman_id').value = p.id;
    $('kode_scan').value = kode;
    $('d-kode').textContent = p.kode_pinjam;
    $('d-peminjam').textContent = p.peminjam;
    $('d-aset').textContent = p.aset;
    $('d-pinjam').textContent = p.tanggal_pinjam;
    $('d-kembali').textContent = p.tanggal_kembali;
    $('d-dikembalikan').textContent = p.tanggal_dikembalikan;
    $('alert-cocok').hidden = false;
    $('alert-cocok').querySelector('span').textContent = 'Barcode cocok dengan peminjaman ' + p.kode_pinjam + '.';
    if (p.hari_terlambat > 0) {
      $('alert-telat').hidden = false;
      $('alert-tepat').hidden = true;
      $('alert-telat').querySelector('span').textContent = 'Terlambat ' + p.hari_terlambat + ' hari dari deadline.';
    } else {
      $('alert-telat').hidden = true;
      $('alert-tepat').hidden = false;
    }
    $('tombol-simpan').disabled = false;
  }

  PAIS.scanner({ kotak: '#kotak-scan', input: '#input-kode', tombol: '#tombol-cari', onKode: prosesKode });

  $('tombol-scan-ulang').addEventListener('click', function () {
    PAIS.tutup('dlg-tidak-cocok');
    $('input-kode').value = '';
    $('input-kode').focus();
  });

  if ($('kode_scan').value) prosesKode($('kode_scan').value);
})();
</script>
@endpush
