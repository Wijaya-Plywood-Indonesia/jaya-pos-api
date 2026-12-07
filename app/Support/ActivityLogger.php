<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat kejadian penting ke tabel activity_log. Gagal mencatat tidak boleh mengganggu
 * proses utama, jadi semua error diabaikan.
 */
class ActivityLogger
{
    public static function record(string $log, string $description, ?Model $subject = null, array $props = [], ?Model $causer = null): void
    {
        try {
            $causer ??= auth()->user();

            DB::table('activity_log')->insert([
                'log_name' => $log,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'causer_type' => $causer ? $causer::class : null,
                'causer_id' => $causer?->getKey(),
                'properties' => $props === [] ? null : json_encode($props, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // abaikan
        }
    }
}
