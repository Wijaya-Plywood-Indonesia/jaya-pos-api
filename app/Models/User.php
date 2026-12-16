<?php

namespace App\Models;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    protected $fillable = [
        'name', 'email', 'password',
        'cafe_id', 'outlet_id', 'pin', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token', 'pin',
        'app_authentication_secret', 'app_authentication_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'is_active' => 'boolean',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /** Pemilik platform: tidak terikat cafe dan punya peran super_admin. */
    public function isSuperAdmin(): bool
    {
        return $this->cafe_id === null && $this->hasRole('super_admin');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // Tanpa cafe: hanya akun yang benar-benar punya peran super_admin
        if ($this->cafe_id === null) {
            return $this->hasRole('super_admin');
        }

        // User cafe: cafe-nya harus aktif, dan role-nya owner atau manager
        return (bool) $this->cafe?->is_active
            && $this->hasAnyRole(['owner', 'manager']);
    }

    /**
     * Hanya owner yang mendaftar sendiri lewat /daftar yang wajib verifikasi email.
     * Staf, manajer, super admin, dan owner cafe buatan admin dianggap sudah terverifikasi,
     * karena akunnya dibuat oleh orang yang sudah dipercaya.
     * Verifikasi memakai kode 6 angka lewat email (lihat EmailCodeService).
     */
    public function mustVerifyEmailAddress(): bool
    {
        return config('jaya.email_codes')
            && $this->cafe_id !== null
            && $this->cafe?->registered_via === 'self'
            && $this->hasRole('owner');
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null || ! $this->mustVerifyEmailAddress();
    }

    // ---- Autentikasi dua langkah (aplikasi authenticator), dipakai Filament ----

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
