<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Pengumuman dari super admin yang tampil di panel semua owner dan manager.
class Announcement extends Model
{
    public const CACHE_KEY = 'announcements.active';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Banner di-cache 1 menit; simpan atau hapus langsung menyegarkan
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** Pengumuman yang sedang tampil, untuk banner. */
    public static function currentlyActive()
    {
        return Cache::remember(self::CACHE_KEY, 60, fn () => static::active()->latest()->limit(3)->get());
    }
}
