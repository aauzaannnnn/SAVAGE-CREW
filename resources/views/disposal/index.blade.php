@extends('layouts.app')
@section('judul', 'Kondisi & Disposal')
@section('konten')
<x-page-header judul="Kondisi & Disposal" sub="Pantau kondisi aset dan proses penghapusan aset yang rusak berat." />

<div class="grid-stat">
    <x-stat-card ikon="check" judul="Kondisi Baik" :angka="$stat['baik']" keterangan="Layak dipinjam" warna="hijau" :href="route('disposal.index', ['kondisi' => 'baik'])" />
    <x-stat-card ikon="wrench" judul="Rusak Ringan" :angka="$stat['ringan']" keterangan="Perlu perbaikan" warna="kuning" :href="route('disposal.index', ['kondisi' => 'rusak_ringan'])" />
    <x-stat-card ikon="alert" judul="Rusak Berat" :angka="$stat['berat']" keterangan="Siap diajukan disposal" warna="merah" :href="route('disposal.index', ['kondisi' => 'rusak_berat'])" />
    <x-stat-card ikon="trash" judul="Sudah Disposal" :angka="$stat['disposal']" keterangan="Dihapus dari inventaris" warna="merah" />
</div>

<div class="grid-2-1 baris-grid">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="box" /><div><h2>Kondisi Aset</h2><p>Kondisi terakhir tiap aset aktif.</p></div></div>
            <div class="tab-filter">
                @foreach(['' => 'Semua', 'baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $k => $l)
                    <a href="{{ route('disposal.index', $k ? ['kondisi' => $k] : []) }}" class="{{ ($tab ?? '') === $k ? 'aktif' : '' }}">{{ $l }}</a>
                @endforeach
            </div>
        </div>
        <div class="tabel-wadah">
        <table class="tabel">
            <thead><tr><th>ID Aset</th><th>Nama Aset</th><th>Lokasi</th><th>Status</th><th>Kondisi</th><th>Terakhir dicek</th><th></th></tr></thead>
            <tbody>
            @forelse($aset as $a)
                <tr>
                    <td class="kode">{{ $a->kode_aset }}</td>
                    <td><b>{{ $a->nama }}</b><span class="sub">{{ $a->kategori->nama }}</span></td>
                    <td class="redup">{{ $a->lokasi->nama }}</td>
                    <td><x-badge :status="$a->status" /></td>
                    <td><x-badge :status="$a->kondisi" /></td>
                    <td class="redup">{{ tanggalIndo($a->dicek_pada, true) }}</td>
                    <td>@if($a->kondisi === 'rusak_berat' && $a->status !== 'dipinjam')<button type="button" class="tombol-ikon" title="Ajukan disposal" data-pilih="{{ $a->kode_aset }}"><x-icon name="arrow-right" /></button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="tabel-kosong">Tidak ada aset.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="kaki-tabel"><span class="redup">{{ $aset->total() }} aset</span>{{ $aset->links() }}</div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="trash" /><div><h2>Ajukan Disposal</h2><p>Hanya aset rusak berat yang dapat didisposal.</p></div></div>
        </div>
        @if($errors->any())
            <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
        @endif
        <form method="post" action="{{ route('disposal.store') }}" id="form-disposal" data-konfirmasi="dlg-konfirmasi">
            @csrf
            <input type="hidden" name="aset_id" id="aset_id" value="{{ old('aset_id') }}">
            <div class="field">
                <label for="kode">ID aset</label>
                <div class="input-tombol">
                    <input id="kode" class="input" placeholder="AST-0000" value="{{ old('kode') }}" name="kode">
                    <button type="button" class="tombol tombol-sekunder" id="tombol-cek">Cek</button>
                </div>
            </div>
            <div id="info-aset" class="panel-kosong" style="text-align:left;padding:14px">Masukkan ID aset lalu tekan Cek.</div>
            <div class="field">
                <label for="alasan">Alasan</label>
                <select name="alasan" id="alasan" required>
                    <option value="">Pilih alasan</option>
                    @foreach($alasan as $a)<option @selected(old('alasan') === $a)>{{ $a }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
            <div class="field"><label for="keterangan">Keterangan</label><textarea id="keterangan" name="keterangan" placeholder="Detail kerusakan, hasil pengecekan teknisi, dll.">{{ old('keterangan') }}</textarea></div>
            <button type="submit" class="tombol tombol-bahaya tombol-penuh" id="tombol-proses" disabled><x-icon name="trash" /> Proses Disposal</button>
        </form>
    </section>
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="clock" /><div><h2>Riwayat Disposal</h2><p>Aset yang sudah dihapus dari inventaris.</p></div></div>
    </div>
    <table class="tabel">
        <thead><tr><th>ID Disposal</th><th>Aset</th><th>Alasan</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($riwayat as $d)
            <tr>
                <td class="kode">{{ $d->kode_disposal }}</td>
                <td>{{ $d->aset->nama }}<span class="sub">{{ $d->aset->kode_aset }}</span></td>
                <td class="redup">{{ $d->alasan }}@if($d->keterangan)<span class="sub">{{ \Illuminate\Support\Str::limit($d->keterangan, 60) }}</span>@endif</td>
                <td class="redup">{{ tanggalIndo($d->tanggal, true) }}</td>
                <td><x-badge status="didisposal" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="tabel-kosong">Belum ada aset yang didisposal.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection

@push('dialog')
<x-dialog id="dlg-konfirmasi" jenis="peringatan" ukuran="sempit tengah">
    <div class="dialog-ikon bg-merah"><x-icon name="trash" /></div>
    <h3 style="font-size:22px">Konfirmasi disposal aset</h3>
    <p class="redup mt-8" id="konfirmasi-teks">Aset akan berstatus Didisposal dan tidak tampil lagi di daftar aktif. Tindakan ini tidak dapat dibatalkan.</p>
    <div class="dialog-kaki">
        <button type="button" class="tombol tombol-sekunder" data-tutup>Batal</button>
        <button type="button" class="tombol tombol-bahaya" data-ya>Ya, proses disposal</button>
    </div>
</x-dialog>

@if($baru)
<x-dialog id="dlg-berhasil" :buka="true" ukuran="sempit tengah">
    <div class="dialog-ikon bg-hijau"><x-icon name="check" /></div>
    <h3 style="font-size:22px">Disposal berhasil</h3>
    <p class="redup mt-8">{{ $baru->aset->nama }} ({{ $baru->aset->kode_aset }}) tercatat sebagai {{ $baru->kode_disposal }} dan dipindahkan ke Riwayat Disposal.</p>
    <div class="dialog-kaki"><button type="button" class="tombol tombol-utama" data-tutup>Selesai</button></div>
</x-dialog>
@endif
@endpush

@push('script')
<script>
(function () {
  const url = @json(url('/disposal/cek')) + '/';
  const $ = (id) => document.getElementById(id);

  async function cek() {
    const kode = $('kode').value.trim().toUpperCase();
    if (!kode) return $('kode').focus();
    $('kode').value = kode;
    const r = await PAIS.ambil(url + encodeURIComponent(kode));
    const info = $('info-aset');
    $('aset_id').value = '';
    $('tombol-proses').disabled = true;
    if (!r.ok) {
      info.className = 'alert alert-bahaya';
      info.textContent = r.data.pesan || 'Aset tidak ditemukan.';
      return;
    }
    const a = r.data;
    info.className = 'panel-aset';
    info.style.display = 'block';
    info.innerHTML = '<div class="label-kecil">Aset</div><h3></h3><div class="redup"></div><div class="mt-8"></div>';
    info.querySelector('h3').textContent = a.nama;
    info.querySelector('.redup').textContent = a.kode_aset + ' · ' + a.kategori + ' · ' + a.lokasi;
    const warna = { baik: 'hijau', rusak_ringan: 'kuning', rusak_berat: 'merah' }[a.kondisi];
    info.querySelector('.mt-8').innerHTML = '<span class="badge badge-' + warna + '">' + a.kondisi_label + '</span>';
    if (a.boleh) {
      $('aset_id').value = a.id;
      $('tombol-proses').disabled = false;
      $('konfirmasi-teks').textContent = a.nama + ' (' + a.kode_aset + ') akan berstatus Didisposal dan tidak tampil lagi di daftar aktif. Tindakan ini tidak dapat dibatalkan.';
    } else {
      const p = document.createElement('div');
      p.className = 'alert alert-bahaya mt-8';
      p.style.marginBottom = 0;
      p.textContent = a.pesan;
      info.appendChild(p);
    }
  }

  $('tombol-cek').addEventListener('click', cek);
  $('kode').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); cek(); } });
  document.querySelectorAll('[data-pilih]').forEach((b) => b.addEventListener('click', () => {
    $('kode').value = b.dataset.pilih; cek(); $('alasan').focus();
  }));
  if ($('kode').value) cek();
})();
</script>
@endpush
