<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneActivityLog extends Command
{
    protected $signature = 'activity:prune {--failed-days= : Umur login gagal (hari)} {--days= : Umur catatan lain (hari)}';

    protected $description = 'Menghapus catatan aktivitas lama. Login gagal (berisi email dan IP) disimpan lebih singkat.';

    public function handle(): int
    {
        $failedDays = max(1, (int) ($this->option('failed-days') ?: config('jaya.log_retention_failed_days', 30)));
        $days = max(1, (int) ($this->option('days') ?: config('jaya.log_retention_days', 365)));

        $failed = DB::table('activity_log')
            ->where('log_name', 'login-gagal')
            ->where('created_at', '<', now()->subDays($failedDays))
            ->delete();

        // Hanya jenis yang tampil di halaman Log Aktivitas; catatan lain tidak disentuh
        $other = DB::table('activity_log')
            ->whereIn('log_name', ['login', 'cafe', 'aplikasi'])
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Dihapus: {$failed} login gagal (> {$failedDays} hari), {$other} catatan lain (> {$days} hari).");

        return self::SUCCESS;
    }
}
