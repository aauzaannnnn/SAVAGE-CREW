@extends('layouts.app')
@section('judul', 'Peminjaman & Scan')
@section('konten')
<x-page-header judul="Peminjaman & Scan" sub="Isi data peminjam, scan barcode aset, lalu simpan peminjaman." />

<div class="grid-stat">
    <x-stat-card ikon="check" judul="Aset Tersedia" :angka="$stat['tersedia']" keterangan="Siap dipinjam" warna="hijau" />
    <x-stat-card ikon="user" judul="Sedang Dipinjam" :angka="$stat['dipinjam']" keterangan="Belum dikembalikan" warna="merah" />
    <x-stat-card ikon="clock" judul="Jatuh Tempo Hari Ini" :angka="$stat['jatuhTempo']" keterangan="Harus kembali hari ini" warna="kuning" />
    <x-stat-card ikon="scan" judul="Dipinjam Hari Ini" :angka="$stat['hariIni']" :keterangan="tanggalIndo(today(), true)" warna="hijau" />
</div>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="clipboard" /><div><h2>Form Peminjaman Aset</h2><p>Isi data peminjam dan scan barcode aset. Detail aset terisi otomatis setelah scan.</p></div></div>
    </div>

    @if($errors->any())
        <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('peminjaman.store') }}" id="form-pinjam" class="grid-2" style="gap:32px" autocomplete="off">
        @csrf
        <input type="hidden" name="aset_id" id="aset_id" value="{{ old('aset_id') }}">
        <input type="hidden" name="kode_scan" id="kode_scan" value="{{ old('kode_scan') }}">

        <div>
            <div class="langkah">1 · Data peminjam</div>
            <div class="grid-input-2">
                <div class="field"><label for="kode_peminjam">Kode peminjam (NIM/NIP)</label><input id="kode_peminjam" name="kode_peminjam" value="{{ old('kode_peminjam') }}" placeholder="mis. 6702224048" required></div>
                <div class="field"><label for="nama_peminjam">Nama peminjam</label><input id="nama_peminjam" name="nama_peminjam" value="{{ old('nama_peminjam') }}" placeholder="Nama lengkap" required></div>
            </div>
            <div id="baris-kontak" hidden>
                <div class="grid-input-2">
                    <div class="field"><label for="jenis">Jenis peminjam</label>
                        <select id="jenis" name="jenis"><option value="mahasiswa" @selected(old('jenis') === 'mahasiswa')>Mahasiswa</option><option value="dosen" @selected(old('jenis') === 'dosen')>Dosen</option></select>
                    </div>
                </div>
            </div>
            <div class="grid-input-2">
                <div class="field"><label for="no_whatsapp">No. WhatsApp <span class="redup">(opsional)</span></label><input id="no_whatsapp" name="no_whatsapp" value="{{ old('no_whatsapp') }}" placeholder="08xxxxxxxxxx" inputmode="tel"></div>
                <div class="field"><label for="email_peminjam">Email <span class="redup">(opsional)</span></label><input id="email_peminjam" type="email" name="email" value="{{ old('email') }}" placeholder="nama@student.ac.id"></div>
            </div>
            <p class="kecil redup" id="info-peminjam" style="margin:-4px 0 14px"></p>

            <div class="langkah">2 · Scan barcode aset</div>
            <div class="kotak-scan" id="kotak-scan">
                <div id="pembaca"></div>
                <div class="placeholder bingkai"><span class="garis-barcode"></span></div>
                <span class="placeholder">Arahkan barcode aset ke kamera</span>
                <button type="button" class="tombol tombol-sekunder tombol-kamera">Nyalakan kamera</button>
            </div>
            <div class="field mt-16">
                <label for="input-kode">Atau ketik kode barcode</label>
                <div class="input-tombol">
                    <input id="input-kode" class="input" placeholder="AST-0000" value="{{ old('kode_scan') }}">
                    <button type="button" class="tombol tombol-sekunder" id="tombol-cari"><x-icon name="search" /> Cari</button>
                </div>
            </div>
            <div class="alert alert-sukses" id="alert-cocok" hidden><x-icon name="check" /><span></span></div>
        </div>

        <div class="pemisah-vertikal">
            <div class="langkah" style="display:flex;justify-content:space-between">3 · Detail peminjaman <span style="text-transform:none;font-weight:400">Terisi otomatis setelah scan</span></div>

            <div class="panel-kosong" id="panel-kosong">Belum ada aset. Scan barcode atau ketik kode aset di langkah 2.</div>
            <div class="panel-aset" id="panel-aset" hidden>
                <div>
                    <div class="label-kecil">Aset</div>
                    <h3 id="d-nama"></h3>
                    <div class="redup" id="d-info"></div>
                    <div class="mt-8" id="d-kondisi"></div>
                </div>
                <div>
                    <div class="label-kecil">ID Pinjam (otomatis)</div>
                    <h3>{{ $kodeBerikut }}</h3>
                    <div class="redup">Dibuat saat disimpan</div>
                </div>
            </div>

            <div class="grid-input-3">
                <div class="field"><label>Tanggal pinjam</label><input type="date" value="{{ $hariIniIso }}" readonly></div>
                <div class="field"><label for="jam_pinjam">Jam pinjam</label><input type="time" id="jam_pinjam" name="jam_pinjam" value="{{ old('jam_pinjam', $jamSekarang) }}" required></div>
                <div class="field"><label for="lama_hari">Lama pinjam (hari)</label><input type="number" id="lama_hari" name="lama_hari" min="1" max="{{ $maks }}" value="{{ old('lama_hari', 1) }}" required></div>
            </div>
            <div class="field"><label>Harus kembali (deadline)</label><input id="deadline" readonly></div>
            <div class="field"><label>Kondisi saat dipinjam</label><input id="d-kondisi-input" readonly placeholder="Terisi otomatis dari data aset"></div>
            <p class="kecil redup" style="margin-bottom:18px">Deadline = tanggal kembali pada jam yang sama dengan jam pinjam. Batas lama pinjam: {{ $maksTeks }}. Kalau lewat deadline aset belum kembali, bot Telegram langsung mengabari staff prodi.</p>
            <div class="deret-tombol">
                <button type="submit" class="tombol tombol-utama" id="tombol-simpan" disabled><x-icon name="check" /> Simpan Peminjaman</button>
                <button type="button" class="tombol tombol-sekunder" id="tombol-batal">Batal</button>
            </div>
        </div>
    </form>
</section>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="clock" /><div><h2>Peminjaman Aktif</h2><p>Aset yang sedang berada di tangan peminjam.</p></div></div>
        <a href="{{ route('reminder.index') }}" class="tautan">Lihat reminder</a>
    </div>
    <div class="tabel-wadah">
    <table class="tabel">
        <thead><tr><th>ID Pinjam</th><th>Peminjam</th><th>Aset</th><th>Tgl Pinjam</th><th>Deadline</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($aktif as $p)
            <tr>
                <td class="kode">{{ $p->kode_pinjam }}</td>
                <td>{{ $p->peminjam->nama }}<span class="sub">{{ ucfirst($p->peminjam->jenis) }}</span></td>
                <td>{{ $p->aset->nama }}<span class="sub">{{ $p->aset->kode_aset }}</span></td>
                <td class="redup">{{ tanggalIndo($p->tanggal_pinjam, true) }}</td>
                <td class="redup">{{ $p->batas_teks }}</td>
                <td><x-badge :status="$p->status_tampil" /></td>
            </tr>
        @empty
            <tr><td colspan="6" class="tabel-kosong">Tidak ada peminjaman aktif.</td></tr>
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
        <button type="button" class="tombol tombol-sekunder" data-tutup id="tombol-batal-scan">Batal</button>
        <button type="button" class="tombol tombol-bahaya" id="tombol-scan-ulang"><x-icon name="scan" /> Scan ulang</button>
    </div>
</x-dialog>

@php $baru = session('pinjam_baru') ? \App\Models\Peminjaman::with('aset', 'peminjam')->find(session('pinjam_baru')) : null; @endphp
@if($baru)
<x-dialog id="dlg-berhasil" :buka="true" ukuran="sempit tengah">
    <div class="dialog-ikon bg-hijau"><x-icon name="check" /></div>
    <h3 style="font-size:22px">Peminjaman berhasil disimpan</h3>
    <p class="redup mt-8">{{ $baru->aset->nama }} ({{ $baru->aset->kode_aset }}) dipinjam oleh {{ $baru->peminjam->nama }}.</p>
    <dl class="daftar-detail mt-16" style="text-align:left">
        <dt>ID pinjam</dt><dd>{{ $baru->kode_pinjam }}</dd>
        <dt>Dipinjam</dt><dd>{{ tanggalIndo($baru->tanggal_pinjam) }}, {{ substr($baru->jam_pinjam, 0, 5) }}</dd>
        <dt>Deadline</dt><dd>{{ tanggalIndo($baru->tanggal_kembali) }}, {{ substr($baru->jam_kembali, 0, 5) }} ({{ $baru->lama_hari }} hari)</dd>
    </dl>
    @php $setNotif = \App\Models\Pengaturan::ambil(); @endphp
    @if($setNotif->tujuanNotif())
        <p class="kecil mt-16" style="color:var(--hijau-tua)">✓ Kalau lewat deadline belum kembali, staff langsung dikabari lewat {{ $setNotif->kanal_notif_label }}.</p>
    @else
        <div class="alert alert-kuning kecil mt-16" style="text-align:left"><x-icon name="info" /><span>Kanal notifikasi staff ({{ $setNotif->kanal_notif_label }}) belum diatur, notifikasi telat belum bisa dikirim. Atur di <a href="{{ route('reminder.index') }}" class="tautan">Reminder</a>.</span></div>
    @endif
    <div class="dialog-kaki">
        <button type="button" class="tombol tombol-utama" data-tutup><x-icon name="plus" /> Peminjaman baru</button>
    </div>
</x-dialog>
@endif
@endpush

@push('script')
<script src="{{ asset('js/vendor/html5-qrcode.min.js') }}"></script>
<script>
(function () {
  const urlAset = @json(url('/scan/aset')) + '/';
  const urlPeminjam = @json(url('/scan/peminjam')) + '/';
  const hariIni = @json($hariIniIso);
  const $ = (id) => document.getElementById(id);
  let asetAktif = null;

  // ---- Langkah 1: peminjam ----
  async function cekPeminjam() {
    const kode = $('kode_peminjam').value.trim();
    if (!kode) { $('baris-kontak').hidden = true; $('info-peminjam').textContent = ''; return; }
    const r = await PAIS.ambil(urlPeminjam + encodeURIComponent(kode));
    if (r.ok) {
      $('baris-kontak').hidden = true;
      $('nama_peminjam').value = r.data.nama;
      $('jenis').value = r.data.jenis;
      if (r.data.no_whatsapp && !$('no_whatsapp').value) $('no_whatsapp').value = r.data.no_whatsapp;
      if (r.data.email && !$('email_peminjam').value) $('email_peminjam').value = r.data.email;
      $('info-peminjam').textContent = 'Peminjam terdaftar · ' + (r.data.jenis === 'dosen' ? 'Dosen' : 'Mahasiswa') + (r.data.kelas ? ' · ' + r.data.kelas : '') + '.';
    } else {
      $('baris-kontak').hidden = false;
      $('info-peminjam').textContent = 'Peminjam baru, akan disimpan otomatis.';
    }
  }
  $('kode_peminjam').addEventListener('change', cekPeminjam);

  // ---- Langkah 2: scan ----
  function tidakCocok(pesan) {
    $('pesan-tidak-cocok').textContent = pesan;
    $('tombol-simpan').disabled = true;
    $('alert-cocok').hidden = true;
    PAIS.buka('dlg-tidak-cocok');
  }

  async function prosesKode(kode) {
    if (asetAktif && kode !== asetAktif.kode_aset) {
      tidakCocok('Kode ' + kode + ' berbeda dengan aset terpilih ' + asetAktif.kode_aset + '. Pastikan aset yang diambil dari loker sudah benar.');
      return;
    }
    const r = await PAIS.ambil(urlAset + encodeURIComponent(kode));
    if (!r.ok) {
      resetAset();
      tidakCocok(r.data.pesan || 'Kode tidak dikenali.');
      return;
    }
    tampilkanAset(r.data, kode);
  }

  function tampilkanAset(a, kode) {
    asetAktif = a;
    $('aset_id').value = a.id;
    $('kode_scan').value = kode;
    $('panel-kosong').hidden = true;
    $('panel-aset').hidden = false;
    $('d-nama').textContent = a.nama;
    $('d-info').textContent = a.kode_aset + ' · ' + a.kategori + ' · ' + a.lokasi;
    const warna = { baik: 'hijau', rusak_ringan: 'kuning', rusak_berat: 'merah' }[a.kondisi];
    $('d-kondisi').innerHTML = '<span class="badge badge-' + warna + '"></span>';
    $('d-kondisi').firstChild.textContent = a.kondisi_label;
    $('d-kondisi-input').value = a.kondisi_label;
    $('alert-cocok').hidden = false;
    $('alert-cocok').querySelector('span').textContent = 'Barcode cocok dengan ID aset ' + a.kode_aset + '.';
    $('tombol-simpan').disabled = false;
  }

  function resetAset() {
    asetAktif = null;
    $('aset_id').value = '';
    $('kode_scan').value = '';
    $('panel-kosong').hidden = false;
    $('panel-aset').hidden = true;
    $('d-kondisi-input').value = '';
    $('alert-cocok').hidden = true;
    $('tombol-simpan').disabled = true;
  }

  const scanner = PAIS.scanner({ kotak: '#kotak-scan', input: '#input-kode', tombol: '#tombol-cari', onKode: prosesKode });

  $('tombol-scan-ulang').addEventListener('click', function () {
    PAIS.tutup('dlg-tidak-cocok');
    resetAset();
    $('input-kode').value = '';
    $('input-kode').focus();
  });
  $('tombol-batal-scan').addEventListener('click', function () {
    if (asetAktif) { $('input-kode').value = asetAktif.kode_aset; $('tombol-simpan').disabled = false; $('alert-cocok').hidden = false; }
  });

  // ---- Langkah 3: deadline = tanggal kembali + jam yang sama dengan jam pinjam (dihitung ulang di server) ----
  function hitungKembali() {
    const n = parseInt($('lama_hari').value, 10);
    const jam = $('jam_pinjam').value;
    if (!(n > 0) || !jam) { $('deadline').value = ''; return; }
    const tgl = new Date(PAIS.tambahHari(hariIni, n) + 'T00:00');
    $('deadline').value = tgl.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }) + ', jam ' + jam.replace(':', '.');
  }
  $('lama_hari').addEventListener('input', hitungKembali);
  $('jam_pinjam').addEventListener('input', hitungKembali);
  hitungKembali();

  $('tombol-batal').addEventListener('click', function () {
    $('form-pinjam').reset();
    $('baris-kontak').hidden = true;
    $('info-peminjam').textContent = '';
    $('input-kode').value = '';
    resetAset();
    scanner.berhenti();
    hitungKembali();
  });

  // Pulihkan state setelah validasi gagal
  if ($('kode_scan').value) prosesKode($('kode_scan').value);
  if ($('kode_peminjam').value) cekPeminjam();
})();
</script>
@endpush
