<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Barcode {{ $aset->kode_aset }} — PAIS</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/pais.css') }}">
    <style>@page { size: A4; margin: 10mm; }</style>
</head>
<body class="halaman-cetak">
    <div class="jangan-cetak deret-tombol" style="margin-bottom:20px">
        <button class="tombol tombol-utama" onclick="window.print()"><x-icon name="printer" /> Cetak</button>
        <label class="field" style="margin:0;flex-direction:row;align-items:center;gap:10px">Jumlah label
            <input type="number" min="1" max="40" value="1" style="width:80px" oninput="perbanyak(this.value)">
        </label>
        <button class="tombol tombol-sekunder" onclick="window.close()">Tutup</button>
        <span class="redup kecil">Ukuran label 50 × 25 mm</span>
    </div>
    <div id="label-wadah">
        <div class="label-barcode">
            {!! $svg !!}
            <b>{{ $aset->ean8 }} · {{ $aset->kode_aset }}</b>
            <small>{{ \Illuminate\Support\Str::limit($aset->nama, 28) }} · Prodi D3 SIA</small>
        </div>
    </div>
    <script>
    function perbanyak(n) {
      const w = document.getElementById('label-wadah');
      const satu = w.firstElementChild;
      w.innerHTML = '';
      for (let i = 0; i < Math.min(40, Math.max(1, n | 0)); i++) w.appendChild(satu.cloneNode(true));
    }
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
    </script>
</body>
</html>
