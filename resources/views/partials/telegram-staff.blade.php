{{-- Status & penautan Telegram staff prodi. Butuh $set (Pengaturan). --}}
@if($set->staffTerhubung())
    <div class="kotak-telegram terhubung">
        <div class="isi">
            <b style="color:var(--hijau-tua)">✓ Telegram staff terhubung</b>
            <p class="kecil redup mt-8">Notifikasi dikirim ke <b>{{ $set->telegram_staff_nama ?: 'chat ' . $set->telegram_staff_chat_id }}</b>. Di bot, ketik <b>/aset</b> untuk aset tersedia atau <b>/telat</b> untuk aset terlambat.</p>
            <div class="deret-tombol mt-8">
                <form method="post" action="{{ route('telegram.tes') }}">@csrf<button class="tombol tombol-sekunder tombol-tg"><x-icon name="send" /> Kirim pesan tes</button></form>
                <form method="post" action="{{ route('telegram.putus') }}" onsubmit="return confirm('Putuskan Telegram staff? Notifikasi berhenti sampai dihubungkan lagi.')">@csrf<button class="tombol tombol-sekunder tombol-tg">Putuskan</button></form>
            </div>
        </div>
    </div>
@elseif($set->linkStaff())
    <div class="kotak-telegram" data-status="{{ route('telegram.status') }}" data-tg-otomatis>
        <div class="qr-telegram">{!! $set->qrStaff() !!}</div>
        <div class="isi">
            <b>Hubungkan Telegram staff</b>
            <p class="kecil redup mt-8">Scan QR ini pakai kamera HP staff prodi, lalu tekan <b>Start</b> di bot. Cukup sekali.</p>
            <p class="kecil mt-8" data-status-teks><span class="titik-tunggu"></span> Menunggu Start…</p>
            <details class="kecil mt-8">
                <summary>Tombol Start tidak muncul?</summary>
                <div class="mt-8">Kirim pesan ini ke bot:</div>
                <div class="link-telegram mt-8"><code>{{ $set->perintahStaff() }}</code><button type="button" class="tombol tombol-sekunder" data-salin="{{ $set->perintahStaff() }}">Salin</button></div>
                <div class="link-telegram mt-8"><code>{{ $set->linkStaff() }}</code><button type="button" class="tombol tombol-sekunder" data-salin="{{ $set->linkStaff() }}">Salin link</button></div>
            </details>
        </div>
    </div>
@else
    <div class="alert alert-kuning kecil"><x-icon name="info" /><span>Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_BOT_USERNAME di .env dulu.</span></div>
@endif
