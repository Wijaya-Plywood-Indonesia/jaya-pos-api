<?php

namespace App\Listeners;

use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cache;

/**
 * Mencatat login web (panel admin): berhasil dan gagal. Laravel mendaftarkan class ini otomatis
 * karena method-nya berawalan "handle" dan bertipe event. Password tidak pernah dicatat.
 */
class LogAuthEvents
{
    public function handleLogin(Login $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        ActivityLogger::record('login', 'Masuk ke panel web', null, [
            'ip' => request()->ip(),
        ], $event->user);
    }

    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $ip = (string) request()->ip();

        // Paling banyak satu catatan per email + IP per menit, supaya serangan tidak membanjiri tabel
        if (! Cache::add('lf:' . md5($email . '|' . $ip), 1, 60)) {
            return;
        }

        ActivityLogger::record('login-gagal', 'Login gagal', null, [
            'email' => mb_substr($email, 0, 120),
            'ip' => $ip,
        ], null);
    }
}
