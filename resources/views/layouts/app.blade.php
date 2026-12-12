<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') — PAIS</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-pais.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:wght@400;600;700;900&display=swap">
    <link rel="stylesheet" href="{{ asset('css/pais.css') }}?v={{ filemtime(public_path('css/pais.css')) }}">
</head>
<body>
@php
$menu = [
    ['dashboard', 'dashboard', 'Dashboard', 'dashboard'],
    ['aset.index', 'box', 'Master Data Aset', 'aset*'],
    ['peminjaman.index', 'scan', 'Peminjaman & Scan', 'peminjaman*'],
    ['pengembalian.index', 'undo', 'Pengembalian', 'pengembalian*'],
    ['disposal.index', 'trash', 'Kondisi & Disposal', 'disposal*'],
    ['reminder.index', 'bell', 'Reminder', 'reminder*'],
    ['laporan.index', 'report', 'Laporan', 'laporan*'],
];
@endphp
<aside class="sidebar">
    <div class="brand">
        <img src="{{ asset('img/logo-pais.png') }}" alt="Logo PAIS">
        <div class="brand-teks"><b>PAIS</b><span>Pengelolaan Aset Informasi Sistem</span></div>
    </div>
    <div class="menu-grup">Menu</div>
    <ul class="menu">
        @foreach($menu as [$route, $ikon, $label, $pola])
            <li><a href="{{ route($route) }}" class="{{ request()->is($pola) ? 'aktif' : '' }}"><x-icon :name="$ikon" />{{ $label }}</a></li>
        @endforeach
    </ul>
    <div class="menu-grup kecil">Akun &amp; Administrasi</div>
    <ul class="menu akun">
        <li><a href="{{ route('profil') }}" class="{{ request()->is('profil*') ? 'aktif' : '' }}"><x-icon name="user" />Profil saya</a></li>
        <li><a href="{{ route('pengaturan') }}" class="{{ request()->is('pengaturan*') ? 'aktif' : '' }}"><x-icon name="settings" />Pengaturan</a></li>
    </ul>
    <div class="kartu-profil">
        <span class="avatar">{{ auth()->user()->inisial }}</span>
        <div>
            <span class="nama">{{ auth()->user()->name }}</span>
            <span class="peran">Admin Prodi D3 SIA</span>
        </div>
        <form action="{{ route('keluar') }}" method="post">
            @csrf
            <button type="submit" title="Keluar"><x-icon name="logout" /></button>
        </form>
    </div>
</aside>

<main class="konten">
    <div class="wadah">
        @yield('konten')
    </div>
</main>

@if(session('sukses'))
    <div class="toast" data-toast><x-icon name="check" />{{ session('sukses') }}</div>
@endif
@if(session('gagal'))
    <div class="toast bahaya" data-toast><x-icon name="alert" />{{ session('gagal') }}</div>
@endif

@stack('dialog')
<script src="{{ asset('js/pais.js') }}?v={{ filemtime(public_path('js/pais.js')) }}"></script>
@stack('script')
</body>
</html>
