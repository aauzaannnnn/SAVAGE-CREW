@extends('layouts.app')
@section('judul', 'Reminder')
@section('konten')
<x-page-header judul="Reminder" sub="Bot Telegram mengabari staff prodi begitu ada aset yang lewat deadline." />

<div class="grid-stat">
    <x-stat-card ikon="send" judul="Notif Terkirim Hari Ini" :angka="$stat['terkirim']" keterangan="Ke Telegram staff" warna="hijau" />
    <x-stat-card ikon="clock" judul="Harus Kembali Hari Ini" :angka="$stat['hariIni']" keterangan="Deadline hari ini" warna="kuning" :href="route('reminder.index', ['tab' => 'jatuh_tempo'])" />
    <x-stat-card ikon="alert" judul="Terlambat" :angka="$stat['terlambat']" keterangan="Lewat deadline" warna="merah" :href="route('reminder.index', ['tab' => 'terlambat'])" />
    <x-stat-card ikon="x" judul="Gagal Terkirim" :angka="$stat['gagal']" keterangan="Perlu kirim ulang" warna="merah" />
</div>

<div class="grid-2-1">
    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="bell" /><div><h2>Peminjaman Aktif</h2><p>Deadline dan status notifikasi ke staff.</p></div></div>
            <div class="deret-tombol">
                <form method="post" action="{{ route('reminder.rekap') }}">
                    @csrf
                    <button class="tombol tombol-sekunder" style="height:38px" @disabled(!$set->tujuanNotif())><x-icon name="send" /> Kirim daftar telat</button>
                </form>
                @if($stat['gagal'])
                <form method="post" action="{{ route('reminder.kirimUlang') }}">
                    @csrf
                    <button class="tombol tombol-sekunder" style="height:38px"><x-icon name="refresh" /> Kirim ulang gagal</button>
                </form>
                @endif
            </div>
        </div>
        <div class="tab-filter" style="margin-bottom:16px">
            @foreach(['semua' => 'Semua', 'terlambat' => 'Terlambat', 'jatuh_tempo' => 'Harus kembali hari ini'] as $k => $l)
                <a href="{{ route('reminder.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'aktif' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
        <div class="tabel-wadah">
        <table class="tabel">
            <thead><tr><th>Peminjam</th><th>Aset</th><th>Deadline</th><th>Status</th><th>Notif ke staff</th></tr></thead>
            <tbody>
            @forelse($daftar as $p)
                @php $r = $p->reminder->where('status', 'terjadwal')->sortBy('jadwal_kirim')->first() ?? $p->reminder->first(); @endphp
                <tr>
                    <td><b>{{ $p->peminjam->nama }}</b><span class="sub">{{ $p->peminjam->kode_peminjam }} · {{ $p->kode_pinjam }}</span></td>
                    <td>{{ $p->aset->nama }}<span class="sub">{{ $p->aset->kode_aset }}</span></td>
                    <td class="redup">{{ $p->batas_teks }}@if($p->status_tampil === 'terlambat')<span class="sub" style="color:var(--merah)">telat {{ $p->lama_telat }}</span>@endif</td>
                    <td><x-badge :status="$p->status_tampil" /></td>
                    <td class="kecil" title="{{ $r?->respon }}">
                        @if(!$r)
                            <span class="redup">{{ $p->status_tampil === 'terlambat' ? 'Masuk rekap pagi' : '-' }}</span>
                        @elseif($r->status === 'terjadwal' && $r->jenis === 'sebelum')
                            <span class="redup">Pengingat {{ \App\Models\Pengaturan::labelPengingat($r->menit_sebelum) }} sebelum</span><span class="sub">{{ $r->jadwal_kirim->translatedFormat('d M H:i') }}</span>
                        @elseif($r->status === 'terjadwal')
                            <span class="redup">Otomatis saat lewat deadline</span>
                        @else
                            <x-badge :status="$r->status" /><span class="sub">{{ $r->jenis === 'sebelum' ? 'Pengingat · ' : '' }}{{ $r->dikirim_pada?->translatedFormat('d M H:i') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="tabel-kosong">Tidak ada data untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </section>

    <section class="kartu">
        <div class="kartu-kepala">
            <div class="kartu-judul"><x-icon name="send" /><div><h2>Notifikasi ke Staff</h2><p>Lewat bot Telegram ke staff prodi.</p></div></div>
        </div>

        @if($errors->any())
            <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
        @endif
        @if($set->staffTerhubung())
            <p class="kecil" style="margin:0 0 14px;color:var(--hijau-tua)">✓ Telegram staff terhubung: <b>{{ $set->telegram_staff_nama ?: 'chat ' . $set->telegram_staff_chat_id }}</b></p>
        @else
            <div class="alert alert-kuning kecil" style="margin:0 0 14px"><x-icon name="info" /><span>Telegram staff belum terhubung. Scan QR di @if(auth()->user()->peran === 'admin')<a href="{{ route('pengaturan') }}"><b>Pengaturan</b></a>@else<b>Pengaturan</b> (admin)@endif.</span></div>
        @endif
        <form method="post" action="{{ route('reminder.pengaturan') }}" id="form-notif">
            @csrf @method('PUT')
            <div class="saklar">
                <div><b>Notifikasi otomatis</b><small>Kabari staff begitu aset lewat deadline.</small></div>
                <label class="toggle"><input type="checkbox" name="reminder_otomatis" value="1" @checked($set->reminder_otomatis)><span></span></label>
            </div>
            @php $dipilih = array_map('intval', (array) old('pengingat_sebelum', $set->pengingatAktif())); @endphp
            <div class="field mt-16">
                <label>Ingatkan staff sebelum deadline</label>
                <div class="pilih-chip">
                    @foreach(\App\Models\Pengaturan::PENGINGAT as $menit => $label)
                        <label><input type="checkbox" name="pengingat_sebelum[]" value="{{ $menit }}" @checked(in_array($menit, $dipilih, true))><span>{{ $label }}</span></label>
                    @endforeach
                </div>
                <span class="kecil redup">Boleh pilih lebih dari satu, mis. 1 hari dan 1 jam sebelum. Kosongkan kalau tidak perlu.</span>
            </div>
            <div class="field"><label for="jam_kirim">Jam rekap pagi</label><input type="time" id="jam_kirim" name="jam_kirim" value="{{ $set->jam }}" required>
                <span class="kecil redup">Tiap hari di jam ini dikirim daftar aset yang masih terlambat (kalau ada).</span></div>
            <button class="tombol tombol-utama tombol-penuh" type="submit">Simpan</button>
        </form>

        @if($set->staffTerhubung())
            <form method="post" action="{{ route('telegram.tes') }}" class="mt-16">@csrf<button class="tombol tombol-sekunder tombol-penuh"><x-icon name="send" /> Kirim pesan tes lewat Telegram</button></form>
        @endif
    </section>
</div>

<section class="kartu mt-16" id="ingatkan-peminjam">
    <div class="kartu-kepala">
        <div class="kartu-judul"><x-icon name="bell" /><div><h2>Ingatkan Peminjam</h2><p>Pencet tombol untuk membuka WhatsApp atau email dengan pesan yang sudah jadi, tinggal kirim.</p></div></div>
    </div>
    <div class="tabel-wadah">
    <table class="tabel">
        <thead><tr><th>Peminjam</th><th>Aset</th><th>Deadline</th><th>Status</th><th style="text-align:right">Ingatkan</th></tr></thead>
        <tbody>
        @forelse($ingatkan as $p)
            @php $wa = $p->linkWa(); $mail = $p->linkEmail(); @endphp
            <tr>
                <td><b>{{ $p->peminjam->nama }}</b>
                    <span class="sub">{{ $p->peminjam->no_whatsapp ?: 'WA belum diisi' }} · {{ $p->peminjam->email ?: 'email belum diisi' }}</span></td>
                <td>{{ $p->aset->nama }}<span class="sub">{{ $p->aset->kode_aset }} · {{ $p->kode_pinjam }}</span></td>
                <td class="redup">{{ $p->batas_teks }}@if($p->status_tampil === 'terlambat')<span class="sub" style="color:var(--merah)">telat {{ $p->lama_telat }}</span>@endif</td>
                <td><x-badge :status="$p->status_tampil" /></td>
                <td>
                    <div class="deret-tombol" style="justify-content:flex-end">
                        @if($wa)
                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="tombol tombol-wa" title="Buka WhatsApp {{ $p->peminjam->nama }}"><x-icon name="send" /> WhatsApp</a>
                        @else
                            <button type="button" class="tombol tombol-sekunder" disabled title="Nomor WhatsApp belum diisi saat peminjaman">WhatsApp</button>
                        @endif
                        @if($mail)
                            <a href="{{ $mail }}" class="tombol tombol-sekunder" title="Buka email ke {{ $p->peminjam->email }}"><x-icon name="send" /> Email</a>
                        @else
                            <button type="button" class="tombol tombol-sekunder" disabled title="Email belum diisi saat peminjaman">Email</button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="tabel-kosong">Tidak ada peminjaman aktif.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <p class="kecil redup mt-8">Pesan otomatis menyesuaikan: pengingat deadline, atau pemberitahuan terlambat kalau sudah lewat. Kontak diisi di form peminjaman.</p>
</section>
@endsection

@push('dialog')
@if(session('pengaturan_tersimpan'))
<x-dialog id="dlg-tersimpan" :buka="true" ukuran="sempit tengah">
    <div class="dialog-ikon bg-hijau"><x-icon name="check" /></div>
    <h3 style="font-size:22px">Pengaturan tersimpan</h3>
    <p class="redup mt-8">Berlaku untuk notifikasi berikutnya.</p>
    <div class="dialog-kaki"><button type="button" class="tombol tombol-utama" data-tutup>Oke</button></div>
</x-dialog>
@endif
@endpush
