<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Masuk') — PAIS</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon-pais.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:wght@400;600;700;900&display=swap">
    <link rel="stylesheet" href="{{ asset('css/pais.css') }}?v={{ filemtime(public_path('css/pais.css')) }}">
</head>
<body>
<div class="auth">
    <section class="auth-kiri">
        <div class="brand">
            <img src="{{ asset('img/logo-pais.png') }}" alt="Logo PAIS" style="width:44px;height:44px">
            <div class="brand-teks"><b>PAIS</b><span>Pengelolaan Aset Informasi Sistem</span></div>
        </div>
        <h1>Kelola aset.<br>Jaga setiap amanah.</h1>
        <p class="lead">Satu tempat untuk inventaris, peminjaman, pengembalian, dan pelaporan aset prodi.</p>
        <ul>
            <li><x-icon name="box" />Inventaris yang tertata</li>
            <li><x-icon name="check" />Peminjaman cepat dengan scan barcode</li>
            <li><x-icon name="clock" />Pengingat pengembalian tepat waktu</li>
        </ul>
        <div class="kaki">Prodi D3 SIA · Sistem Manajemen Aset</div>
    </section>
    <section class="auth-kanan">
        <div class="auth-form">
            @yield('konten')
        </div>
    </section>
</div>
</body>
</html>
