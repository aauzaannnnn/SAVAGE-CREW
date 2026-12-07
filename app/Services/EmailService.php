<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

class EmailService
{
    /** Mailer "log"/"array" hanya menulis ke file, bukan benar-benar mengirim. */
    public function siap(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    /** @return array{ok: bool, respon: string} */
    public function kirim(string $email, string $subjek, string $pesan): array
    {
        if (! $this->siap()) {
            return ['ok' => false, 'respon' => 'Email belum disetel di .env (MAIL_MAILER masih "' . config('mail.default') . '").'];
        }

        try {
            Mail::send('emails.reminder', ['pesan' => $pesan], function ($m) use ($email, $subjek) {
                $m->to($email)->subject($subjek);
            });
            return ['ok' => true, 'respon' => 'Terkirim ke ' . $email];
        } catch (\Throwable $e) {
            return ['ok' => false, 'respon' => mb_substr($e->getMessage(), 0, 1000)];
        }
    }
}
