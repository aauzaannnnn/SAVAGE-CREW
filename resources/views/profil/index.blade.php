@extends('layouts.app')
@section('judul', 'Profil saya')
@section('konten')
<x-page-header judul="Profil saya" sub="Kelola data akun dan kata sandi Anda." />

@if($errors->any())
    <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
@endif

<div class="grid-2">
    <section class="kartu">
        <div class="profil-kepala">
            <span class="avatar">{{ $user->inisial }}</span>
            <div><h2 style="font-size:22px">{{ $user->name }}</h2><p class="redup">{{ '@' . $user->username }} · Admin Prodi D3 SIA</p></div>
        </div>
        <form method="post" action="{{ route('profil') }}">
            @csrf @method('PUT')
            <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="field"><label for="no_telepon">No. telepon</label><input id="no_telepon" name="no_telepon" value="{{ old('no_telepon', $user->no_telepon) }}"></div>
            <div class="field"><label>Peran</label><input value="Administrator" readonly></div>
            <button class="tombol tombol-utama" type="submit">Simpan profil</button>
        </form>
    </section>

    <div>
        <section class="kartu">
            <div class="kartu-kepala">
                <div class="kartu-judul"><x-icon name="lock" /><div><h2>Ubah kata sandi</h2><p>Minimal 8 karakter.</p></div></div>
            </div>
            <form method="post" action="{{ route('profil.password') }}">
                @csrf @method('PUT')
                <div class="field"><label for="password_lama">Kata sandi lama</label><input id="password_lama" type="password" name="password_lama" required></div>
                <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required></div>
                <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required></div>
                <button class="tombol tombol-utama" type="submit">Ubah kata sandi</button>
            </form>
        </section>
        <section class="kartu">
            <div class="kartu-kepala">
                <div class="kartu-judul"><x-icon name="logout" /><div><h2>Keluar</h2><p>Akhiri sesi di perangkat ini.</p></div></div>
                <form method="post" action="{{ route('keluar') }}">@csrf<button class="tombol tombol-bahaya" type="submit">Keluar</button></form>
            </div>
        </section>
    </div>
</div>
@endsection
