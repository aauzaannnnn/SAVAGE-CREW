<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => \App\Http\Middleware\AdminOnly::class]);
        // Lewat ngrok / hosting di belakang proxy: ikuti https dari header X-Forwarded-*,
        // supaya link CSS/JS/form tidak jadi http (diblokir browser sebagai mixed content).
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('masuk'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        // Telegram memanggil webhook tanpa token form; keamanannya lewat header rahasia.
        $middleware->validateCsrfTokens(except: ['telegram/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token form basi (halaman terbuka lama / dibuka sebelum browser di-restart):
        // jangan tampilkan "Page Expired", kembalikan ke form dengan token baru.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            $pesan = 'Sesi halaman sudah habis. Silakan coba lagi.';
            return redirect()->back()->withInput($request->except('password', '_token'))->withErrors(['sesi' => $pesan])->with('gagal', $pesan);
        });
    })->create();
