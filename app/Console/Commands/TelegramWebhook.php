<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class TelegramWebhook extends Command
{
    protected $signature = 'telegram:webhook {aksi=pasang : pasang | hapus | info}';
    protected $description = 'Pasang, hapus, atau cek webhook bot Telegram (pakai TELEGRAM_WEBHOOK_URL di .env)';

    public function handle(TelegramService $telegram): int
    {
        if (! $telegram->siap()) {
            $this->error('Isi TELEGRAM_BOT_TOKEN di .env terlebih dahulu.');
            return self::FAILURE;
        }

        if ($this->argument('aksi') === 'info') {
            $i = $telegram->infoWebhook();
            $this->line('URL      : ' . (($i['url'] ?? '') ?: '(belum ada, mode polling)'));
            $this->line('Antrian  : ' . ($i['pending_update_count'] ?? 0) . ' pesan');
            if (! empty($i['last_error_message'])) {
                $this->warn('Error terakhir: ' . $i['last_error_message'] . ' (' . date('d/m H:i', $i['last_error_date']) . ')');
            }
            return self::SUCCESS;
        }

        if ($this->argument('aksi') === 'hapus') {
            $h = $telegram->hapusWebhook();
            $this->line($h['ok'] ? 'Webhook dihapus. Kosongkan TELEGRAM_WEBHOOK_URL di .env supaya bot kembali ke mode polling.' : 'Gagal: ' . $h['respon']);
            return $h['ok'] ? self::SUCCESS : self::FAILURE;
        }

        $url = config('services.telegram.webhook_url');
        $rahasia = config('services.telegram.webhook_secret');
        if (! $url || ! str_starts_with($url, 'https://')) {
            $this->error('Isi TELEGRAM_WEBHOOK_URL di .env dengan alamat https ngrok, mis. https://nama.ngrok-free.app/01_Proter/pais/public/telegram/webhook');
            return self::FAILURE;
        }
        if (! $rahasia) {
            $this->error('Isi TELEGRAM_WEBHOOK_SECRET di .env (huruf/angka acak, 20+ karakter).');
            return self::FAILURE;
        }

        $h = $telegram->pasangWebhook($url, $rahasia);
        if (! $h['ok']) {
            $this->error('Gagal: ' . $h['respon']);
            return self::FAILURE;
        }
        Cache::forget('telegram_offset');
        $telegram->aturMenu();
        $this->info("Webhook terpasang ke {$url}");
        $this->line('Coba kirim pesan ke bot. Kalau tidak dibalas, jalankan: php artisan telegram:webhook info');
        return self::SUCCESS;
    }
}
