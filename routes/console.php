<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bersihkan catatan aktivitas lama setiap hari. Butuh cron: * * * * * php artisan schedule:run
Illuminate\Support\Facades\Schedule::command('activity:prune')->dailyAt('03:30');

// Penanda bahwa scheduler (cron) benar-benar berjalan. Dibaca halaman Kesehatan Sistem.
Illuminate\Support\Facades\Schedule::call(fn () => Illuminate\Support\Facades\Cache::put('monitor:scheduler', now()->timestamp, 3600))
    ->everyFiveMinutes()
    ->name('monitor-heartbeat');
