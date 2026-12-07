@props(['judul', 'sub' => ''])
<div class="header-halaman">
    <div>
        <h1>{{ $judul }}</h1>
        <p>{{ $sub }}</p>
    </div>
    <div class="header-aksi">
        <form class="cari-global" action="{{ route('aset.index') }}" method="get">
            <x-icon name="search" />
            <input type="search" name="cari" placeholder="Cari ID atau nama aset..." value="{{ request('cari') }}">
        </form>
        <a href="{{ route('reminder.index') }}" class="tombol-notif" title="Reminder">
            <x-icon name="bell" />
            @if(($jumlahTerlambat ?? 0) > 0)<span class="titik"></span>@endif
        </a>
    </div>
</div>
