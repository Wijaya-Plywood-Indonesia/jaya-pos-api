<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Pengumuman dari super admin yang tampil di panel semua owner dan manager.
class Announcement extends Model
{
    // Kunci baru (v2): isi cache sekarang array biasa, bukan objek Eloquent
    public const CACHE_KEY = 'announcements.active.v2';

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

    /**
     * Pengumuman yang sedang tampil, untuk banner. Yang disimpan di cache hanya array biasa
     * (Laravel tidak mau memulihkan objek Eloquent dari cache).
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function currentlyActive()
    {
        $rows = Cache::remember(self::CACHE_KEY, 60, fn () => static::active()
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'message' => $a->message,
                'level' => $a->level,
                'ts' => $a->updated_at?->timestamp,
            ])
            ->all());

        return collect($rows)->map(fn (array $r) => (object) $r);
    }
}
