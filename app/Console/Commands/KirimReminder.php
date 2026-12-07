<?php

namespace App\Console\Commands;

use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class KirimReminder extends Command
{
    protected $signature = 'reminder:kirim';
    protected $description = 'Kirim notifikasi ke staff: pengingat sebelum deadline, aset lewat deadline, dan rekap pagi';

    public function handle(ReminderService $service): int
    {
        $antrian = Reminder::with('peminjaman.peminjam', 'peminjaman.aset')
            ->where('kanal', 'staff')
            ->where('status', 'terjadwal')
            ->where('jadwal_kirim', '<=', now())
            ->whereHas('peminjaman', fn ($q) => $q->where('status', 'dipinjam'))
            ->orderBy('jadwal_kirim')
            ->get();

        foreach ($antrian as $r) {
            $ok = $service->kirim($r);
            $this->line(($ok ? '[TERKIRIM] ' : '[GAGAL]    ') . "{$r->peminjaman->kode_pinjam} {$r->peminjaman->aset->nama}" . ($ok ? '' : " ({$r->respon})"));
        }

        $rekap = $service->rekapPagi();
        if ($rekap) {
            $this->line(($rekap['ok'] ? '[REKAP]    terkirim' : '[REKAP]    gagal (' . $rekap['respon'] . ')'));
        }

        $this->info('Selesai: ' . $antrian->count() . ' notifikasi diproses.');
        return self::SUCCESS;
    }
}
