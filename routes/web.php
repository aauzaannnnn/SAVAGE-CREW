<?php

use App\Http\Controllers\AsetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposalController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'masuk'));

// Webhook bot Telegram (dipanggil Telegram lewat ngrok, dilindungi header rahasia).
Route::post('/telegram/webhook', TelegramWebhookController::class)->middleware('throttle:120,1')->name('telegram.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:10,1');
    Route::get('/pemulihan', [AuthController::class, 'formPemulihan'])->name('pemulihan');
    Route::post('/pemulihan', [AuthController::class, 'kirimPemulihan'])->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
    Route::post('/aset', [AsetController::class, 'store'])->name('aset.store');
    Route::get('/aset/{aset}', [AsetController::class, 'show'])->name('aset.show');
    Route::put('/aset/{aset}', [AsetController::class, 'update'])->name('aset.update');
    Route::delete('/aset/{aset}', [AsetController::class, 'destroy'])->name('aset.destroy');
    Route::get('/aset/{aset}/barcode', [AsetController::class, 'barcode'])->name('aset.barcode');
    Route::get('/aset/{aset}/barcode.png', [AsetController::class, 'unduhBarcode'])->name('aset.barcode.png');
    Route::get('/aset/{aset}/barcode/cetak', [AsetController::class, 'cetakBarcode'])->name('aset.barcode.cetak');
    Route::post('/aset/{aset}/barcode/simpan', [AsetController::class, 'simpanBarcode'])->name('aset.barcode.simpan');

    Route::get('/scan/aset/{kode}', [PeminjamanController::class, 'cariAset'])->name('scan.aset');
    Route::get('/scan/peminjam/{kode}', [PeminjamanController::class, 'cariPeminjam'])->name('scan.peminjam');
    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');

    Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
    Route::get('/scan/pengembalian/{kode}', [PengembalianController::class, 'cari'])->name('scan.pengembalian');
    Route::post('/pengembalian', [PengembalianController::class, 'store'])->name('pengembalian.store');
    Route::get('/pengembalian/{pengembalian}/bukti', [PengembalianController::class, 'bukti'])->name('pengembalian.bukti');

    Route::get('/disposal', [DisposalController::class, 'index'])->name('disposal.index');
    Route::get('/disposal/cek/{kode}', [DisposalController::class, 'cek'])->name('disposal.cek');
    Route::post('/disposal', [DisposalController::class, 'store'])->name('disposal.store');

    Route::get('/reminder', [ReminderController::class, 'index'])->name('reminder.index');
    Route::put('/reminder/pengaturan', [ReminderController::class, 'simpanPengaturan'])->name('reminder.pengaturan');
    Route::post('/reminder/kirim-ulang', [ReminderController::class, 'kirimUlang'])->name('reminder.kirimUlang');
    Route::post('/reminder/rekap', [ReminderController::class, 'kirimRekap'])->name('reminder.rekap');
    Route::get('/telegram-staff', [ReminderController::class, 'statusTelegram'])->name('telegram.status');
    Route::post('/telegram-staff/tes', [ReminderController::class, 'tesTelegram'])->name('telegram.tes');
    Route::post('/telegram-staff/putus', [ReminderController::class, 'putusTelegram'])->name('telegram.putus');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update']);
    Route::put('/profil/password', [ProfilController::class, 'ubahPassword'])->name('profil.password');

    Route::middleware('admin')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::put('/pengaturan', [PengaturanController::class, 'update']);
    });
});
