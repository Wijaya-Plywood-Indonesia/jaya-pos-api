<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\PersonalAccessToken;

class Cafe extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tax_percent' => 'decimal:2',
        'service_percent' => 'decimal:2',
        'is_active' => 'boolean',
        'settings_confirmed_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Cafe baru, dari pendaftaran mandiri atau dibuat super admin
        static::created(function (Cafe $cafe) {
            \App\Support\ActivityLogger::record('cafe', 'Cafe baru terdaftar', $cafe, [
                'nama' => $cafe->name,
                'cara' => $cafe->registered_via === 'self' ? 'daftar sendiri' : 'dibuat admin',
            ]);
        });

        // Cafe dinonaktifkan dari mana pun (tabel, form edit, Tinker): cabut semua token tablet
        static::updated(function (Cafe $cafe) {
            if ($cafe->wasChanged('is_active')) {
                \App\Support\ActivityLogger::record(
                    'cafe',
                    $cafe->is_active ? 'Cafe diaktifkan' : 'Cafe dinonaktifkan',
                    $cafe,
                    ['nama' => $cafe->name]
                );
            }

            if ($cafe->wasChanged('is_active') && ! $cafe->is_active) {
                $userIds = User::where('cafe_id', $cafe->id)->pluck('id');

                PersonalAccessToken::where('tokenable_type', User::class)
                    ->whereIn('tokenable_id', $userIds)
                    ->delete();
            }
        });
    }

    /**
     * Cafe yang boleh dipakai tablet dan API. Cafe hasil pendaftaran mandiri baru boleh
     * setelah emailnya terverifikasi; cafe buatan admin langsung boleh.
     */
    public function scopeVerified(Builder $query): Builder
    {
        // Fitur kode email dimatikan: semua cafe boleh dipakai
        if (! config('jaya.email_codes')) {
            return $query;
        }

        return $query->where(function (Builder $q) {
            $q->where('registered_via', '!=', 'self')
                ->orWhereNull('registered_via')
                ->orWhereHas('users', function (Builder $u) {
                    $u->whereNotNull('email_verified_at')
                        ->whereHas('roles', fn (Builder $r) => $r->where('name', 'owner'));
                });
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Owner cafe (user ber-role owner) */
    public function owner(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class)->whereHas('roles', fn (Builder $r) => $r->where('name', 'owner'));
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}