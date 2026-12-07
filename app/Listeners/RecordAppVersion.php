<?php

namespace App\Listeners;

use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Events\TokenAuthenticated;

/**
 * Mencatat versi aplikasi kasir pada token tablet. Aplikasi mengirim header X-App-Version.
 * Hanya menulis ke database kalau versinya berubah, jadi tidak menambah beban tiap permintaan.
 * Gagal mencatat tidak boleh mengganggu kasir, jadi semua error diabaikan.
 */
class RecordAppVersion
{
    public function handle(TokenAuthenticated $event): void
    {
        try {
            $version = (string) request()->header('X-App-Version', '');

            if (! preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $version)) {
                return;
            }

            $token = $event->token;

            if (($token->app_version ?? null) === $version) {
                return;
            }

            DB::table('personal_access_tokens')
                ->where('id', $token->id)
                ->update(['app_version' => $version]);
        } catch (\Throwable $e) {
            // abaikan
        }
    }
}
