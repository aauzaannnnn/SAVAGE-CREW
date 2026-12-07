@extends('layouts.auth')
@section('judul', 'Pemulihan akun')
@section('konten')
    <h2>Pemulihan akun</h2>
    <p class="sub">Masukkan email akun. Kami kirim tautan untuk membuat kata sandi baru.</p>

    @if($errors->any())
        <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
    @endif
    @if(session('sukses'))
        <div class="alert alert-sukses"><x-icon name="check" />{{ session('sukses') }}</div>
    @endif

    <form method="post" action="{{ route('pemulihan') }}" novalidate>
        @csrf
        <div class="field">
            <label for="email">Email akun</label>
            <div class="input-ikon">
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@pais.ac.id" class="input" autofocus>
                <x-icon name="mail" />
            </div>
        </div>
        <button class="tombol tombol-utama mt-16" type="submit">Kirim tautan pemulihan</button>
        <a href="{{ route('masuk') }}" class="tombol tombol-sekunder mt-16">Kembali ke halaman masuk</a>
    </form>
    <p class="catatan">Hubungi admin prodi jika email akun tidak lagi aktif.</p>
@endsection
