<?php

use Illuminate\Support\Facades\Schedule;

// F-RMD-04: kirim reminder yang jadwalnya sudah lewat, dicek tiap menit.
Schedule::command('reminder:kirim')->everyMinute()->withoutOverlapping();

// Mode polling: ambil pesan bot tiap 10 detik. Berhenti otomatis kalau webhook (ngrok) dipakai.
Schedule::command('telegram:sinkron')->everyTenSeconds()->withoutOverlapping()
    ->when(fn () => blank(config('services.telegram.webhook_url')));
