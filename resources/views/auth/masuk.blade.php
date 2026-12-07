@extends('layouts.auth')
@section('judul', 'Masuk')
@section('konten')
    <h2>Selamat datang kembali</h2>
    <p class="sub">Masuk untuk mengelola aset PAIS.</p>

    @if($errors->any())
        <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
    @endif
    @if(session('sukses'))
        <div class="alert alert-sukses"><x-icon name="check" />{{ session('sukses') }}</div>
    @endif

    <form method="post" action="{{ route('masuk') }}" novalidate>
        @csrf
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <div class="input-ikon">
                <input id="password" type="password" name="password" placeholder="Masukkan password" class="input">
                <x-icon name="lock" />
            </div>
        </div>
        <label class="cek kecil" style="margin:6px 0 30px"><input type="checkbox" name="ingat" value="1"> Ingat saya</label>
        <button class="tombol tombol-utama" type="submit">Masuk</button>
        <a href="{{ route('pemulihan') }}" class="tombol tombol-sekunder mt-16">Lupa kata sandi?</a>
    </form>
    <p class="catatan">Gunakan akun yang terdaftar di sistem.</p>
@endsection
