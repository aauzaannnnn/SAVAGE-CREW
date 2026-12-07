<?php

namespace App\Console\Commands;

use App\Services\BotTelegramService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Cara lama menerima pesan bot (polling getUpdates), dipakai kalau webhook belum dipasang.
 * Begitu webhook aktif (TELEGRAM_WEBHOOK_URL diisi), Telegram mengirim pesan langsung ke
 * /telegram/webhook dan perintah ini tidak dijadwalkan lagi.
 */
class SinkronTelegram extends Command
{
    protected $signature = 'telegram:sinkron';
    protected $description = 'Ambil pesan baru dari bot Telegram (mode polling) dan balas';

    public function handle(TelegramService $telegram, BotTelegramService $bot): int
    {
        if (! $telegram->siap()) {
            $this->error('Isi TELEGRAM_BOT_TOKEN di .env terlebih dahulu.');
            return self::FAILURE;
        }

        try {
            $update = $telegram->ambilUpdate((int) Cache::get('telegram_offset', 0));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        foreach ($update as $u) {
            Cache::forever('telegram_offset', $u['update_id'] + 1);
            $balasan = $bot->proses($u);
            if ($balasan !== null) {
                $this->line('[BALAS] ' . ($u['message']['chat']['first_name'] ?? '') . ': ' . mb_substr($u['message']['text'] ?? '', 0, 60));
            }
        }
        return self::SUCCESS;
    }
}
