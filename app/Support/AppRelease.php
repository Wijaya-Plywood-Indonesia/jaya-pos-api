<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Info rilis aplikasi kasir. Nilai dari panel (tabel platform_settings) didahulukan;
 * bila belum pernah diisi, dipakai nilai .env (config/jaya.php). Jadi .env lama tetap jalan.
 */
class AppRelease
{
    public const KEYS = [
        'app_version' => 'jaya.app_version',
        'app_min_version' => 'jaya.app_min_version',
        'app_download_url' => 'jaya.app_download_url',
        'app_update_notes' => 'jaya.app_update_notes',
    ];

    /** @var array<string, string|null>|null */
    private static ?array $stored = null;

    public static function get(string $key): ?string
    {
        $stored = self::stored();

        if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
            return $stored[$key];
        }

        $fallback = config(self::KEYS[$key] ?? '');

        return ($fallback === null || $fallback === '') ? null : (string) $fallback;
    }

    public static function latest(): string
    {
        return (string) self::get('app_version');
    }

    public static function min(): string
    {
        return (string) (self::get('app_min_version') ?: '0.0.0');
    }

    public static function url(): ?string
    {
        return self::get('app_download_url');
    }

    public static function notes(): ?string
    {
        return self::get('app_update_notes');
    }

    /** Nilai yang tersimpan di database saja (tanpa .env), untuk mengisi form. */
    public static function stored(): array
    {
        if (self::$stored !== null) {
            return self::$stored;
        }

        try {
            if (! Schema::hasTable('platform_settings')) {
                return self::$stored = [];
            }

            return self::$stored = DB::table('platform_settings')
                ->whereIn('key', array_keys(self::KEYS))
                ->pluck('value', 'key')
                ->all();
        } catch (\Throwable $e) {
            return self::$stored = [];
        }
    }

    /** Simpan nilai baru. Kosong berarti kembali memakai .env. */
    public static function save(array $values): void
    {
        foreach (array_keys(self::KEYS) as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            $value = trim((string) $values[$key]);

            DB::table('platform_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value === '' ? null : $value, 'updated_at' => now(), 'created_at' => now()],
            );
        }

        self::$stored = null;
    }
}
