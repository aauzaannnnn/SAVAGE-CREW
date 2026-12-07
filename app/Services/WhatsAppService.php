<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /** Ubah 08xx menjadi 628xx. */
    public function normalisasi(string $nomor): string
    {
        $nomor = preg_replace('/\D/', '', $nomor);
        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }
        return $nomor;
    }

    /** @return array{ok: bool, respon: string} */
    public function kirim(string $nomor, string $pesan): array
    {
        $token = config('services.whatsapp.token');
        if (! $token) {
            return ['ok' => false, 'respon' => 'Token WhatsApp gateway belum diisi di .env (WA_GATEWAY_TOKEN).'];
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(config('services.whatsapp.url'), [
                    'target' => $this->normalisasi($nomor),
                    'message' => $pesan,
                    'countryCode' => '62',
                ]);

            $ok = $res->successful() && ($res->json('status') ?? true) !== false;
            return ['ok' => $ok, 'respon' => mb_substr($res->body(), 0, 1000)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'respon' => $e->getMessage()];
        }
    }
}
