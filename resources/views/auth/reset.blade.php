@extends('layouts.auth')
@section('judul', 'Kata sandi baru')
@section('konten')
    <h2>Buat kata sandi baru</h2>
    <p class="sub">Minimal 8 karakter.</p>
    @if($errors->any())
        <div class="alert alert-bahaya"><x-icon name="alert" />{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', request('email')) }}"></div>
        <div class="field"><label>Kata sandi baru</label><input type="password" name="password"></div>
        <div class="field"><label>Ulangi kata sandi</label><input type="password" name="password_confirmation"></div>
        <button class="tombol tombol-utama mt-16" type="submit">Simpan kata sandi</button>
    </form>
@endsection
