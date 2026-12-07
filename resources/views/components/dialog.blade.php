@props(['id', 'judul' => null, 'sub' => null, 'ukuran' => '', 'jenis' => 'info', 'buka' => false])
<div class="dialog-latar {{ $buka ? 'buka' : '' }}" id="{{ $id }}" role="dialog" aria-modal="true">
    <div {{ $attributes->merge(['class' => 'dialog ' . $ukuran . ($jenis === 'peringatan' ? ' peringatan' : '')]) }}>
        @if($judul)
        <div class="dialog-kepala">
            <div>
                <h3>{{ $judul }}</h3>
                @if($sub)<p>{{ $sub }}</p>@endif
            </div>
            <button type="button" class="tombol tombol-sekunder" data-tutup style="height:38px">Tutup</button>
        </div>
        @endif
        {{ $slot }}
    </div>
</div>
