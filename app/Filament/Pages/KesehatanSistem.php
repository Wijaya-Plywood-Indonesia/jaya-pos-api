<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\ActivityLogger;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

// Super admin: pemeriksaan teknis server sekali lihat (konfigurasi, scheduler, antrean, log error, penyimpanan, backup).
class KesehatanSistem extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Kesehatan Sistem';

    protected static ?string $title = 'Kesehatan Sistem';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'kesehatan-sistem';

    protected string $view = 'filament.pages.kesehatan-sistem';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'Pemeriksaan cepat kondisi server. Status backup hosting tidak bisa dibaca dari aplikasi, jadi dicatat manual di bawah.';
    }

    /** Muat ulang angka (menghapus cache ukuran penyimpanan). */
    public function segarkan(): void
    {
        abort_unless(static::canAccess(), 403);

        Cache::forget('monitor:storage-size');
        Cache::forget('monitor:db-size');
    }

    /** Catat bahwa database baru saja diunduh dan disimpan terpisah dari server. */
    public function catatBackup(): void
    {
        abort_unless(static::canAccess(), 403);

        DB::table('platform_settings')->updateOrInsert(
            ['key' => 'last_backup_at'],
            ['value' => now()->toDateTimeString(), 'updated_at' => now(), 'created_at' => now()],
        );

        ActivityLogger::record('aplikasi', 'Backup manual dicatat', null, ['nama' => 'Database diunduh dan disimpan terpisah']);

        Notification::make()->title('Backup dicatat')->success()->send();
    }

    public function backupTerakhir(): ?\Illuminate\Support\Carbon
    {
        try {
            $v = DB::table('platform_settings')->where('key', 'last_backup_at')->value('value');

            return $v ? \Illuminate\Support\Carbon::parse($v) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** @return list<array{nama:string,status:string,detail:string}> status: ok | warn | info */
    public function pemeriksaan(): array
    {
        $rows = [];
        $add = function (string $nama, string $status, string $detail) use (&$rows) {
            $rows[] = ['nama' => $nama, 'status' => $status, 'detail' => $detail];
        };

        // Konfigurasi
        $add(
            'Mode debug',
            config('app.debug') ? 'warn' : 'ok',
            config('app.debug')
                ? 'APP_DEBUG aktif. Saat terjadi error, detail teknis bisa tampil ke pengunjung. Set APP_DEBUG=false di .env.'
                : 'Nonaktif (benar untuk produksi).',
        );

        $add(
            'Alamat HTTPS',
            str_starts_with((string) config('app.url'), 'https://') ? 'ok' : 'warn',
            'APP_URL: ' . config('app.url'),
        );

        $add(
            'Mode aplikasi',
            config('app.env') === 'production' ? 'ok' : 'warn',
            'APP_ENV: ' . config('app.env'),
        );

        // Scheduler (cron)
        $beat = Cache::get('monitor:scheduler');
        if ($beat) {
            $menit = (int) round((time() - (int) $beat) / 60);
            $add('Scheduler (cron)', $menit <= 15 ? 'ok' : 'warn', "Terakhir jalan {$menit} menit lalu."
                . ($menit <= 15 ? '' : ' Pembersihan log otomatis ikut tertunda. Periksa cron di hosting.'));
        } else {
            $add('Scheduler (cron)', 'warn', 'Belum pernah terdeteksi jalan. Pasang cron: * * * * * php artisan schedule:run (pembersihan log otomatis butuh ini).');
        }

        // Antrean
        $driver = (string) config('queue.default');
        if ($driver === 'sync') {
            $add('Antrean', 'info', 'Memakai sync: tidak ada antrean di latar belakang.');
        } else {
            try {
                $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
                $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
                $add(
                    'Antrean',
                    $failed > 0 ? 'warn' : 'ok',
                    "Driver {$driver}: {$pending} menunggu, {$failed} gagal."
                    . ($failed > 0 ? ' Lihat tabel failed_jobs; ulangi dengan php artisan queue:retry all.' : '')
                    . ($pending > 0 ? ' Pastikan ada worker (php artisan queue:work) yang memprosesnya.' : ''),
                );
            } catch (\Throwable $e) {
                $add('Antrean', 'warn', 'Tidak bisa dibaca: ' . $e->getMessage());
            }
        }

        // Email
        $mailer = (string) config('mail.default');
        $add(
            'Pengiriman email',
            (config('jaya.email_codes') && in_array($mailer, ['log', 'array'], true)) ? 'warn' : 'info',
            "MAIL_MAILER: {$mailer}. Kode email " . (config('jaya.email_codes') ? 'aktif' : 'nonaktif') . '.'
            . ((config('jaya.email_codes') && in_array($mailer, ['log', 'array'], true)) ? ' Email tidak benar-benar terkirim dengan mailer ini.' : ''),
        );

        // MFA
        $add(
            'MFA super admin',
            config('jaya.superadmin_mfa_required') ? 'ok' : 'warn',
            config('jaya.superadmin_mfa_required')
                ? 'Wajib.'
                : 'Tidak diwajibkan (JAYA_SUPERADMIN_MFA=false). Aktifkan sebelum peluncuran resmi.',
        );

        // Log error
        [$jumlah, $terbaru, $namaLog] = $this->errorLog();
        $add(
            'Error di log server',
            $jumlah > 0 ? 'warn' : 'ok',
            $namaLog === null
                ? 'Belum ada file log.'
                : "{$jumlah} error dalam 24 jam terakhir (file {$namaLog})."
                    . ($terbaru ? ' Terbaru: ' . implode(' | ', $terbaru) : ''),
        );

        // Penyimpanan
        $total = @disk_total_space(base_path());
        $bebas = @disk_free_space(base_path());
        if ($total && $bebas !== false) {
            $persen = round($bebas / $total * 100);
            $add(
                'Ruang disk',
                ($persen < 15 || $bebas < 1024 ** 3) ? 'warn' : 'ok',
                $this->bytes($bebas) . ' bebas dari ' . $this->bytes($total) . " ({$persen}%)."
                . ($persen < 15 ? ' Hampir penuh, bersihkan file lama atau tambah kuota.' : ''),
            );
        }

        $add('Foto dan file unggahan', 'info', $this->bytes($this->ukuranStorage()) . ' di storage/app/public.');
        $add('Ukuran database', 'info', $this->bytes($this->ukuranDatabase()) . '.');

        // Backup manual
        $b = $this->backupTerakhir();
        $batas = max(1, (int) config('jaya.backup_warn_days', 7));
        if ($b === null) {
            $add('Backup manual', 'warn', 'Belum ada catatan. Unduh database dari hosting, simpan di tempat terpisah, lalu catat di bawah.');
        } else {
            $hari = (int) $b->diffInDays(now());
            $add('Backup manual', $hari > $batas ? 'warn' : 'ok', 'Dicatat ' . $b->format('d M Y H:i') . " ({$hari} hari lalu)."
                . ($hari > $batas ? " Lebih dari {$batas} hari, saatnya unduh lagi." : ''));
        }

        return $rows;
    }

    /** @return array{0:int,1:list<string>,2:?string} jumlah error 24 jam, 3 pesan terbaru, nama file */
    private function errorLog(): array
    {
        try {
            $files = glob(storage_path('logs/laravel*.log')) ?: [];

            if (! $files) {
                return [0, [], null];
            }

            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
            $file = $files[0];

            $size = filesize($file);
            $fh = fopen($file, 'rb');
            fseek($fh, max(0, $size - 262144)); // hanya 256 KB terakhir
            $tail = (string) stream_get_contents($fh);
            fclose($fh);

            preg_match_all('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] [\w.\-]+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY): (.{0,140})/m', $tail, $m, PREG_SET_ORDER);

            $batas = now()->subDay();
            $baru = array_values(array_filter($m, fn ($x) => \Illuminate\Support\Carbon::parse($x[1])->gte($batas)));

            $terbaru = array_map(
                fn ($x) => substr($x[1], 5, 11) . ' ' . trim($x[2]),
                array_slice(array_reverse($baru), 0, 3),
            );

            return [count($baru), $terbaru, basename($file)];
        } catch (\Throwable $e) {
            return [0, [], null];
        }
    }

    private function ukuranStorage(): int
    {
        return (int) Cache::remember('monitor:storage-size', 900, function () {
            $total = 0;
            $dir = storage_path('app/public');

            if (! is_dir($dir)) {
                return 0;
            }

            try {
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    $total += $f->isFile() ? $f->getSize() : 0;
                }
            } catch (\Throwable $e) {
                // ukuran sebagian lebih baik daripada gagal
            }

            return $total;
        });
    }

    private function ukuranDatabase(): int
    {
        return (int) Cache::remember('monitor:db-size', 900, function () {
            try {
                $conn = DB::connection();

                if ($conn->getDriverName() === 'mysql') {
                    $r = $conn->selectOne(
                        'SELECT COALESCE(SUM(data_length + index_length), 0) AS b FROM information_schema.tables WHERE table_schema = ?',
                        [$conn->getDatabaseName()],
                    );

                    return (int) ($r->b ?? 0);
                }

                $path = $conn->getDatabaseName();

                return is_file($path) ? (int) filesize($path) : 0;
            } catch (\Throwable $e) {
                return 0;
            }
        });
    }

    private function bytes(int|float $b): string
    {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $unit) {
            if ($b < 1024 || $unit === 'TB') {
                return ($i === 0 ? (string) round($b) : number_format($b, 1, ',', '.')) . ' ' . $unit;
            }

            $b /= 1024;
        }

        return '';
    }
}
