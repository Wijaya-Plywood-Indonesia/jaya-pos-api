<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResetAdminMfa extends Command
{
    protected $signature = 'admin:mfa-reset {email : Email super admin} {--force : Lewati konfirmasi}';

    protected $description = 'Menghapus autentikasi dua langkah milik super admin (bila HP dan kode pemulihan hilang)';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();

        if (! $user || ! $user->isSuperAdmin()) {
            $this->error('Super admin dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Hapus autentikasi dua langkah milik {$user->email}? Ia harus mengaturnya ulang saat masuk berikutnya.")) {
            return self::FAILURE;
        }

        $user->forceFill([
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
        ])->save();

        Log::warning('MFA super admin direset lewat perintah artisan', ['user_id' => $user->id, 'email' => $user->email]);

        $this->info('Autentikasi dua langkah dihapus. Akun ini wajib mengaturnya lagi saat masuk.');

        return self::SUCCESS;
    }
}
