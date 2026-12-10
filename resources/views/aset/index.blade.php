@extends('layouts.app')
@section('judul', 'Master Data Aset')
@section('konten')
<x-page-header judul="Master Data Aset" sub="Kelola dan pantau seluruh data aset di PAIS." />

<div class="grid-stat">
    <x-stat-card ikon="box" judul="Total Aset" :angka="$stat['total']" keterangan="Di luar aset disposal" warna="hijau" />
    <x-stat-card ikon="laptop" judul="Aset Aktif" :angka="$stat['aktif']" keterangan="Tersedia + sedang dipinjam" warna="hijau" :href="route('aset.index', ['status' => 'tersedia'])" />
    <x-stat-card ikon="wrench" judul="Aset Dalam Perawatan" :angka="$stat['perawatan']" keterangan="Status perbaikan" warna="kuning" :href="route('aset.index', ['status' => 'perbaikan'])" />
    <x-stat-card ikon="trash" judul="Aset Disposal" :angka="$stat['disposal']" keterangan="Sudah dihapus dari inventaris" warna="merah" :href="route('aset.index', ['status' => 'didisposal'])" />
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="layers" /><div><h2>Daftar Aset</h2><p>Informasi lengkap seluruh aset yang tersedia.</p></div></div>
        <button type="button" class="tombol tombol-utama" data-buka="dlg-tambah"><x-icon name="plus" /> Tambah Aset</button>
    </div>

    <form method="get" class="filter-bar">
        <div class="cari field" style="margin:0">
            <x-icon name="search" />
            <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari aset berdasarkan ID, nama, kategori...">
        </div>
        <div class="field" style="margin:0">
            <select name="kategori" onchange="this.form.submit()">
                <option value="">Kategori</option>
                @foreach($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </div>
        <div class="field" style="margin:0">
            <select name="lokasi" onchange="this.form.submit()">
                <option value="">Lokasi</option>
                @foreach($lokasi as $l)<option value="{{ $l->id }}" @selected(request('lokasi') == $l->id)>{{ $l->nama }}</option>@endforeach
            </select>
        </div>
        <div class="field" style="margin:0">
            <select name="status" onchange="this.form.submit()">
                <option value="">Status</option>
                @foreach(\App\Models\Aset::STATUS as $kode => $label)<option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <a href="{{ route('aset.index') }}" class="tombol tombol-sekunder"><x-icon name="refresh" /> Reset Filter</a>
    </form>

    <div class="tabel-wadah mt-16">
    <table class="tabel">
        <thead><tr><th>No</th><th>ID Aset</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Kondisi</th><th>Tanggal Input</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($aset as $i => $a)
            <tr>
                <td>{{ $aset->firstItem() + $i }}</td>
                <td class="kode">{{ $a->kode_aset }}</td>
                <td><b>{{ $a->nama }}</b></td>
                <td class="redup">{{ $a->kategori->nama }}</td>
                <td class="redup">{{ $a->lokasi->nama }}</td>
                <td><x-badge :status="$a->status" /></td>
                <td><x-badge :status="$a->kondisi" /></td>
                <td class="redup">{{ tanggalIndo($a->created_at, true) }}</td>
                <td>
                    <div class="aksi">
                        <button type="button" class="tombol-ikon hijau" title="Lihat detail" data-detail="{{ route('aset.show', $a) }}"><x-icon name="eye" /></button>
                        <button type="button" class="tombol-ikon" title="Ubah" data-edit="{{ route('aset.show', $a) }}"><x-icon name="pencil" /></button>
                        <form action="{{ route('aset.destroy', $a) }}" method="post" data-konfirmasi="dlg-hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol-ikon" title="Hapus" @disabled($a->status === 'dipinjam') data-nama="{{ $a->kode_aset }} — {{ $a->nama }}"><x-icon name="trash" /></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="tabel-kosong">Tidak ada aset yang cocok dengan filter.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>

    <div class="kaki-tabel">
        <span class="redup">Filter aktif: <b style="color:var(--teks)">{{ collect([request('cari') ? '"' . request('cari') . '"' : null, $kategori->firstWhere('id', request('kategori'))?->nama, $lokasi->firstWhere('id', request('lokasi'))?->nama, request('status') ? labelStatus(request('status')) : null])->filter()->implode(' · ') ?: 'Semua aset' }}</b> · {{ $aset->total() }} data</span>
        {{ $aset->links() }}
    </div>
</section>

<div class="grid-2">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="clock" /><div><h2>Aktivitas Terbaru</h2><p>Aktivitas terbaru terkait aset.</p></div></div>
        </div>
        <ul class="timeline">
        @forelse($aktivitas as $log)
            <li>
                <span class="ikon-kotak"><x-icon :name="['peminjaman' => 'clipboard', 'pengembalian' => 'undo', 'disposal' => 'trash', 'hapus_aset' => 'trash'][$log->aksi] ?? 'box'" /></span>
                <div><b>{{ $log->keterangan }}</b><small>{{ $log->created_at->translatedFormat('d M Y') }} • {{ $log->created_at->format('H:i') }}</small></div>
            </li>
        @empty
            <li class="redup">Belum ada aktivitas.</li>
        @endforelse
        </ul>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="chart" /><div><h2>Ringkasan Status Aset</h2><p>Persentase status seluruh aset aktif.</p></div></div>
        </div>
        @php
            $warnaStatus = ['tersedia' => 'var(--hijau)', 'dipinjam' => 'var(--biru)', 'perbaikan' => 'var(--kuning)', 'tidak_aktif' => 'var(--merah)'];
            $totalAktif = max(1, collect($warnaStatus)->keys()->sum(fn ($s) => $statusAset[$s] ?? 0));
            $sudut = 0; $irisan = [];
            foreach ($warnaStatus as $s => $w) {
                $n = ($statusAset[$s] ?? 0) / $totalAktif * 360;
                $irisan[] = "$w {$sudut}deg " . ($sudut + $n) . 'deg';
                $sudut += $n;
            }
        @endphp
        <div class="donat-wadah">
            <div class="donat" style="background:conic-gradient({{ implode(',', $irisan) }})">
                <div class="lubang"><div><b>{{ $stat['total'] }}</b><small>Total Aset</small></div></div>
            </div>
            <div class="legenda">
                @foreach($warnaStatus as $s => $w)
                    <span class="titik-teks" style="--warna:{{ $w }}">{{ labelStatus($s) }}</span>
                    <span>{{ $statusAset[$s] ?? 0 }} <small class="redup" style="font-weight:400">({{ number_format(($statusAset[$s] ?? 0) / $totalAktif * 100, 1, ',', '.') }}%)</small></span>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection

@push('dialog')
{{-- Tambah aset --}}
<x-dialog id="dlg-tambah" judul="Tambah aset" sub="ID aset dan barcode dibuat otomatis setelah disimpan." :buka="$errors->any() && !old('_edit')" ukuran="sempit">
    <form method="post" action="{{ route('aset.store') }}">
        @csrf
        @if($errors->any() && !old('_edit'))
            <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
        @endif
        <div class="field"><label>Nama aset</label><input name="nama" value="{{ old('_edit') ? '' : old('nama') }}" placeholder="mis. Proyektor Epson EB-X51" required></div>
        <div class="field">
            <label>Kategori</label>
            <select name="kategori_id" required>
                <option value="">Pilih kategori</option>
                @foreach($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id') == $k->id)>{{ $k->nama }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label>Lokasi</label>
            <select name="lokasi_id" required>
                <option value="">Pilih lokasi</option>
                @foreach($lokasi as $l)<option value="{{ $l->id }}" @selected(old('lokasi_id') == $l->id)>{{ $l->nama }}</option>@endforeach
            </select>
        </div>
        <div class="alert alert-info kecil" style="margin:4px 0 0"><x-icon name="info" />Status awal <b>Tersedia</b>, kondisi <b>Baik</b>.</div>
        <div class="dialog-kaki">
            <button type="button" class="tombol tombol-sekunder" data-tutup>Batal</button>
            <button type="submit" class="tombol tombol-utama"><x-icon name="check" /> Simpan aset</button>
        </div>
    </form>
</x-dialog>

{{-- Hasil barcode setelah tambah --}}
@if($asetBaru)
<x-dialog id="dlg-barcode" judul="Aset berhasil ditambahkan" sub="Barcode dibuat otomatis dari ID aset. Cetak, unduh, atau simpan untuk ditempel pada aset." :buka="true">
    <div class="kotak-barcode">
        {!! app(\App\Services\BarcodeService::class)->svg($asetBaru->kode_aset) !!}
        <div class="kode">{{ $asetBaru->ean8 }} · {{ $asetBaru->kode_aset }}</div>
        <div class="info">{{ $asetBaru->nama }} · {{ $asetBaru->kategori->nama }} · {{ $asetBaru->lokasi->nama }}</div>
        <div class="status">Status: {{ $asetBaru->status_label }} · Kondisi: {{ $asetBaru->kondisi_label }}</div>
    </div>
    <div class="dialog-kaki antara">
        <div class="deret-tombol">
            <a href="{{ route('aset.barcode.cetak', $asetBaru) }}" target="_blank" class="tombol tombol-sekunder"><x-icon name="printer" /> Cetak barcode</a>
            <a href="{{ route('aset.barcode.png', $asetBaru) }}" class="tombol tombol-sekunder"><x-icon name="download" /> Unduh PNG</a>
        </div>
        <form method="post" action="{{ route('aset.barcode.simpan', $asetBaru) }}">
            @csrf
            <button class="tombol tombol-utama" type="submit">Simpan barcode</button>
        </form>
    </div>
</x-dialog>
@endif

{{-- Detail aset --}}
<x-dialog id="dlg-detail" judul="Detail aset" sub="Informasi lengkap dan barcode aset.">
    <div class="kotak-barcode" id="detail-barcode"></div>
    <dl class="daftar-detail mt-16" id="detail-isi"></dl>
    <div class="dialog-kaki">
        <a href="#" target="_blank" class="tombol tombol-sekunder" id="detail-cetak" data-print-langsung><x-icon name="printer" /> Print</a>
        <a href="#" class="tombol tombol-sekunder" id="detail-png"><x-icon name="download" /> Unduh PNG</a>
    </div>
</x-dialog>

{{-- Edit aset --}}
<x-dialog id="dlg-edit" judul="Edit aset" sub="ID aset tidak dapat diubah." :buka="$errors->any() && old('_edit')" ukuran="sempit">
    <form method="post" id="form-edit" action="{{ old('_edit') }}">
        @csrf @method('PUT')
        <input type="hidden" name="_edit" id="edit-url" value="{{ old('_edit') }}">
        @if($errors->any() && old('_edit'))
            <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
        @endif
        <div class="field"><label>ID aset</label><input id="edit-kode" readonly></div>
        <div class="field"><label>Nama aset</label><input name="nama" id="edit-nama" value="{{ old('_edit') ? old('nama') : '' }}" required></div>
        <div class="field">
            <label>Lokasi</label>
            <select name="lokasi_id" id="edit-lokasi" required>
                @foreach($lokasi as $l)<option value="{{ $l->id }}" @selected(old('lokasi_id') == $l->id)>{{ $l->nama }}</option>@endforeach
            </select>
        </div>
        <div class="dialog-kaki">
            <button type="button" class="tombol tombol-sekunder" data-tutup>Batal</button>
            <button type="submit" class="tombol tombol-utama">Simpan perubahan</button>
        </div>
    </form>
</x-dialog>

{{-- Konfirmasi hapus --}}
<x-dialog id="dlg-hapus" ukuran="sempit tengah">
    <div class="dialog-ikon bg-merah"><x-icon name="trash" /></div>
    <h3 style="font-size:20px">Hapus aset ini?</h3>
    <p class="redup mt-8" id="hapus-nama">Aset akan dihapus dari daftar.</p>
    <div class="dialog-kaki">
        <button type="button" class="tombol tombol-sekunder" data-tutup>Batal</button>
        <button type="button" class="tombol tombol-bahaya" data-ya>Ya, hapus</button>
    </div>
</x-dialog>
@endpush

@push('script')
<script>
(function () {
  if (new URLSearchParams(location.search).get('tambah')) PAIS.buka('dlg-tambah');

  document.querySelectorAll('[data-konfirmasi="dlg-hapus"] button[type=submit]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.getElementById('hapus-nama').textContent = b.dataset.nama + ' akan dihapus dari daftar aset.';
    });
  });

  document.addEventListener('click', async function (e) {
    const det = e.target.closest('[data-detail]');
    const ed = e.target.closest('[data-edit]');
    if (!det && !ed) return;
    const r = await PAIS.ambil((det || ed).dataset.detail || (det || ed).dataset.edit);
    if (!r.ok) return alert('Data aset tidak ditemukan.');
    const a = r.data;
    if (det) {
      document.getElementById('detail-barcode').innerHTML = a.barcode_svg + '<div class="kode">' + a.ean8 + ' · ' + a.kode_aset + '</div>';
      const isi = [['ID aset', a.kode_aset], ['Nama', a.nama], ['Kategori', a.kategori], ['Lokasi', a.lokasi],
        ['Status', a.status_label], ['Kondisi', a.kondisi_label], ['Tanggal input', a.tanggal_input], ['Terakhir dicek', a.dicek_pada]];
      document.getElementById('detail-isi').innerHTML = isi.map(function (x) {
        const dd = document.createElement('dd'); dd.textContent = x[1];
        return '<dt>' + x[0] + '</dt>' + dd.outerHTML;
      }).join('');
      document.getElementById('detail-cetak').href = a.url_cetak;
      document.getElementById('detail-png').href = a.url_png;
      PAIS.buka('dlg-detail');
    } else {
      document.getElementById('form-edit').action = a.url_update;
      document.getElementById('edit-url').value = a.url_update;
      document.getElementById('edit-kode').value = a.kode_aset;
      document.getElementById('edit-nama').value = a.nama;
      document.getElementById('edit-lokasi').value = a.lokasi_id;
      PAIS.buka('dlg-edit');
    }
  });
})();
</script>
@endpush
