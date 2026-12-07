@extends('layouts.app')
@section('judul', 'Pengaturan sistem')
@section('konten')
<x-page-header judul="Pengaturan" sub="Atur batas peminjaman, pengingat, dan audit aktivitas." />

@if($errors->any())
    <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
@endif

<form method="post" action="{{ route('pengaturan') }}" class="grid-2">
    @csrf @method('PUT')
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="clipboard" /><div><h2>Peminjaman</h2><p>Batas waktu yang berlaku di form peminjaman.</p></div></div>
        </div>
        <div class="label" style="margin-bottom:10px">Lama maksimal peminjaman (hari)</div>
        @php $bebas = (bool) old('tanpa_batas', $set->tanpaBatas()); @endphp
        <div class="deret-tombol" style="align-items:center;gap:14px">
            <div class="stepper" id="stepper-lama" @if($bebas) data-bebas @endif>
                <button type="button" data-langkah="-1" aria-label="Kurangi" @disabled($bebas)>−</button>
                <input type="number" name="lama_maks_pinjam" id="lama_maks" min="1" max="{{ \App\Models\Pengaturan::LAMA_PALING_LAMA }}" value="{{ old('lama_maks_pinjam', $set->tanpaBatas() ? 7 : $set->lama_maks_pinjam) }}" @if($bebas) hidden @endif>
                <span class="stepper-bebas" id="lama_bebas" @if(!$bebas) hidden @endif>∞</span>
                <button type="button" data-langkah="1" aria-label="Tambah" @disabled($bebas)>+</button>
            </div>
            <label class="kecil" style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="tanpa_batas" value="1" id="tanpa_batas" @checked($bebas)> Tanpa batas (∞)</label>
        </div>
        <p class="kecil redup mt-8">Isi 1–{{ \App\Models\Pengaturan::LAMA_PALING_LAMA }} hari, atau centang <b>Tanpa batas</b>. Default 7 hari.</p>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="shield" /><div><h2>Notifikasi &amp; audit</h2><p>Notifikasi Telegram ke staff prodi dan pencatatan aktivitas.</p></div></div>
        </div>
        <div class="saklar">
            <div><b>Notifikasi otomatis</b><small>Bot mengabari staff begitu ada aset lewat deadline.</small></div>
            <label class="toggle"><input type="checkbox" name="reminder_otomatis" value="1" @checked($set->reminder_otomatis)><span></span></label>
        </div>
        <div class="saklar">
            <div><b>Catat aktivitas</b><small>Simpan log tambah aset, peminjaman, pengembalian, disposal.</small></div>
            <label class="toggle"><input type="checkbox" name="catat_aktivitas" value="1" @checked($set->catat_aktivitas)><span></span></label>
        </div>
        <div class="field mt-16"><label for="jam_kirim">Jam rekap pagi</label><input type="time" id="jam_kirim" name="jam_kirim" value="{{ old('jam_kirim', $set->jam) }}" required></div>
        <button type="submit" class="tombol tombol-utama tombol-penuh">Simpan pengaturan</button>
    </section>
</form>

<section class="kartu">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="send" /><div><h2>Telegram staff prodi</h2><p>Akun Telegram yang menerima notifikasi aset terlambat.</p></div></div>
    </div>
    @include('partials.telegram-staff')
</section>

@if($linkBot = \App\Models\Pengaturan::linkBot())
<section class="kartu mt-16">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="send" /><div><h2>Bot CekAset</h2><p>Untuk mahasiswa, dosen, dan staff: cek ketersediaan aset lewat Telegram.</p></div></div>
    </div>
    <div class="kotak-telegram">
        <div class="qr-telegram">{!! \App\Models\Pengaturan::qrBot() !!}</div>
        <div class="isi">
            <b>{{ '@' . config('services.telegram.username') }}</b>
            <p class="kecil redup mt-8">Scan QR atau buka link, tekan <b>Start</b>, lalu tanya seperti chat biasa. Contoh: "Apakah proyektor tersedia?" QR ini boleh dicetak dan ditempel di ruang Prodi.</p>
            <div class="link-telegram mt-8"><code>{{ $linkBot }}</code><button type="button" class="tombol tombol-sekunder" data-salin="{{ $linkBot }}">Salin link</button></div>
            <div class="deret-tombol mt-8">
                <a href="{{ $linkBot }}" target="_blank" rel="noopener" class="tombol tombol-sekunder tombol-tg"><x-icon name="send" /> Buka bot</a>
            </div>
        </div>
    </div>
</section>
@endif
@endsection

@push('dialog')
@if(session('pengaturan_tersimpan'))
<x-dialog id="dlg-tersimpan" :buka="true" ukuran="sempit tengah">
    <div class="dialog-ikon bg-hijau"><x-icon name="check" /></div>
    <h3 style="font-size:22px">Pengaturan tersimpan</h3>
    <p class="redup mt-8">Perubahan langsung berlaku di seluruh sistem.</p>
    <div class="dialog-kaki"><button type="button" class="tombol tombol-utama" data-tutup>Oke</button></div>
</x-dialog>
@endif
@endpush

@push('script')
<script>
document.querySelectorAll('[data-langkah]').forEach(function (b) {
  b.addEventListener('click', function () {
    const i = document.getElementById('lama_maks');
    i.value = Math.min({{ \App\Models\Pengaturan::LAMA_PALING_LAMA }}, Math.max(1, (parseInt(i.value, 10) || 7) + parseInt(b.dataset.langkah, 10)));
  });
});
// Tanpa batas: angka disembunyikan, tampil ∞.
document.getElementById('tanpa_batas').addEventListener('change', function () {
  const bebas = this.checked;
  document.getElementById('lama_maks').hidden = bebas;
  document.getElementById('lama_bebas').hidden = !bebas;
  document.querySelectorAll('#stepper-lama [data-langkah]').forEach(function (b) { b.disabled = bebas; });
});
</script>
@endpush
