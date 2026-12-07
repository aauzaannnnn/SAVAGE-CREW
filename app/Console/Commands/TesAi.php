<?php

namespace App\Console\Commands;

use App\Services\AsistenAiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class TesAi extends Command
{
    protected $signature = 'ai:tes {pertanyaan? : pertanyaan contoh} {--staff : tanya sebagai staff}';
    protected $description = 'Coba asisten AI (Gemini) langsung dari terminal, tanpa Telegram';

    public function handle(AsistenAiService $ai): int
    {
        if (! $ai->siap()) {
            $this->warn('GEMINI_API_KEY belum diisi di .env, jadi ini jawaban pencarian biasa (tanpa AI).');
        }
        Cache::forget($ai->kunciRiwayat('tes-terminal'));
        $this->line('Model: ' . config('services.gemini.model'));
        $this->line('Tanya: ' . ($this->argument('pertanyaan') ?: 'Proyektor ada yang bisa dipinjam?'));
        $this->newLine();
        $this->line($ai->jawab('tes-terminal', ($this->argument('pertanyaan') ?: 'Proyektor ada yang bisa dipinjam?'), (bool) $this->option('staff')));
        $this->newLine();
        $this->line('Kalau ada "(Asisten AI sedang bermasalah…)", lihat penyebabnya di storage/logs/laravel.log.');
        return self::SUCCESS;
    }
}
