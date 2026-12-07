<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class TelegramChatId extends Command
{
    protected $signature = 'telegram:chat-id';
    protected $description = 'Tampilkan chat ID orang yang baru mengirim pesan ke bot Telegram PAIS';

    public function handle(TelegramService $telegram): int
    {
        if (! $telegram->siap()) {
            $this->error('Isi TELEGRAM_BOT_TOKEN di .env terlebih dahulu.');
            return self::FAILURE;
        }

        // Pesan masuk dibaca oleh telegram:sinkron, jadi ambil dari catatannya dulu.
        $chat = array_values(Cache::get('telegram_chat_terakhir', []));
        if (! $chat) {
            try {
                $chat = $telegram->chatTerbaru();
            } catch (\RuntimeException $e) {
                $this->error($e->getMessage());
                return self::FAILURE;
            }
        }

        if (! $chat) {
            $this->warn('Belum ada pesan. Minta peminjam membuka bot lalu menekan Start, lalu jalankan perintah ini lagi.');
            return self::SUCCESS;
        }

        $this->table(['Chat ID', 'Nama', 'Username', 'Pesan terakhir'], array_map(fn ($c) => [
            $c['chat_id'], $c['nama'], $c['username'] ? '@' . $c['username'] : '-', $c['pesan'] ?? '-',
        ], $chat));
        $this->line('Biasanya tidak perlu: peminjam yang membuka link Start dari PAIS otomatis tertaut.');

        return self::SUCCESS;
    }
}
