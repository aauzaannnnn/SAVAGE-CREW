@props(['ikon', 'judul', 'angka', 'keterangan' => '', 'warna' => 'hijau', 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat warna-{{ $warna }}">
    <div class="ikon-bulat"><x-icon :name="$ikon" /></div>
    <div>
        <div class="judul">{{ $judul }}</div>
        <div class="angka">{{ $angka }}</div>
        <div class="ket">{{ $keterangan }}</div>
    </div>
    <span class="indikator"></span>
</{{ $tag }}>
