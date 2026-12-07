<?php

namespace App\Http\Controllers;

use App\Services\BotTelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Telegram mengirim setiap pesan bot ke sini (lewat ngrok / domain publik). */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, BotTelegramService $bot)
    {
        // Hanya Telegram yang tahu kode rahasia ini (dikirim saat setWebhook).
        $rahasia = (string) config('services.telegram.webhook_secret');
        if ($rahasia === '' || ! hash_equals($rahasia, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(403);
        }

        try {
            $bot->proses($request->all());
        } catch (\Throwable $e) {
            // Tetap balas 200 supaya Telegram tidak mengirim ulang pesan yang sama terus-menerus.
            Log::error('Webhook Telegram gagal: ' . $e->getMessage());
        }
        return response()->json(['ok' => true]);
    }
}
