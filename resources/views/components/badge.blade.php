@props(['status'])
@php
$warna = match ($status) {
    'tersedia', 'baik', 'terkirim', 'tepat_waktu', 'dikembalikan', 'selesai' => 'hijau',
    'dipinjam', 'terjadwal' => 'biru',
    'perbaikan', 'jatuh_tempo', 'rusak_ringan' => 'kuning',
    'terlambat', 'gagal', 'rusak_berat' => 'merah',
    default => 'abu',
};
@endphp
<span {{ $attributes->merge(['class' => 'badge badge-' . $warna]) }}>{{ labelStatus($status) }}</span>
