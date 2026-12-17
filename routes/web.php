<?php

use App\Events\OrderStatusUpdated;
use App\Http\Controllers\LupaPasswordController;
use App\Http\Controllers\PermintaanDataController;
use App\Http\Controllers\RegisterCafeController;
use App\Http\Controllers\VerifikasiEmailController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// Halaman depan
Route::view('/', 'landing');

// Pendaftaran mandiri. Dibatasi 10 percobaan per jam per alamat IP.
Route::get('/daftar', [RegisterCafeController::class, 'show'])->name('daftar');
Route::post('/daftar', [RegisterCafeController::class, 'store'])->middleware('throttle:10,60');

// Verifikasi email dengan kode 6 angka (untuk owner yang baru mendaftar)
Route::get('/verifikasi', [VerifikasiEmailController::class, 'show'])->name('verifikasi');
Route::post('/verifikasi', [VerifikasiEmailController::class, 'verify'])->middleware('throttle:10,10');
Route::post('/verifikasi/kirim-ulang', [VerifikasiEmailController::class, 'resend'])->middleware('throttle:5,10')->name('verifikasi.kirim-ulang');
Route::post('/verifikasi/keluar', [VerifikasiEmailController::class, 'logout'])->name('verifikasi.keluar');

// Lupa password: kode 6 angka lewat email, lalu password baru
Route::get('/lupa-password', [LupaPasswordController::class, 'form'])->name('lupa-password');
Route::post('/lupa-password', [LupaPasswordController::class, 'send'])->middleware('throttle:5,10');
Route::get('/reset-password', [LupaPasswordController::class, 'resetForm'])->name('reset-password');
Route::post('/reset-password', [LupaPasswordController::class, 'reset'])->middleware('throttle:10,10');
Route::view('/reset-password/selesai', 'auth.reset-selesai')->name('reset-password.selesai');

// Syarat dan kebijakan privasi (draf, tinjau dulu sebelum dipublikasikan)
Route::view('/syarat', 'legal', ['type' => 'syarat'])->name('syarat');
Route::get('/privasi', fn() => response()->file(resource_path('legal/privasi-id.html')))->name('privasi');
Route::get('/privacy', fn() => response()->file(resource_path('legal/privacy-en.html')))->name('privacy');

// Permintaan hak data pelanggan (hapus, salinan, perbaikan). Dibatasi 5 kiriman per jam per alamat IP.
Route::get('/permintaan-data', [PermintaanDataController::class, 'show'])->name('permintaan-data');
Route::post('/permintaan-data', [PermintaanDataController::class, 'store'])->middleware('throttle:5,60')->name('permintaan-data.kirim');

// Tes Pusher 
Route::get('/test-pusher', function () {
    try {
        Broadcast::channel('orders', fn() => true);

        event(new OrderStatusUpdated(
            orderId: 999,
            status: 'test',
            message: 'Tes koneksi backend Laravel ke Pusher berhasil!'
        ));

        return response()->json([
            'status' => 'ok',
            'message' => 'Event berhasil dikirim ke Pusher.',
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});
