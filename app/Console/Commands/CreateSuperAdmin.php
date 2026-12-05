<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create
        {name : Nama super admin}
        {email : Email untuk login panel}';

    protected $description = 'Membuat akun super admin (tanpa cafe). Password diminta di terminal.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));

        if (User::where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimal 12 karakter)');
        $confirm = $this->secret('Ulangi password');

        if ($password !== $confirm) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }

        if (strlen((string) $password) < 12) {
            $this->error('Password minimal 12 karakter.');

            return self::FAILURE;
        }

        Role::findOrCreate('super_admin', 'web');

        $user = User::create([
            'name' => $this->argument('name'),
            'email' => $email,
            'password' => $password, // di-hash otomatis oleh model
            'cafe_id' => null,
            'outlet_id' => null,
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('super_admin');

        $this->info("Super admin {$email} dibuat. Login di /admin.");

        return self::SUCCESS;
    }
}