<?php

namespace App\Models\Concerns;

use App\Models\Cafe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCafe
{
    protected static function bootBelongsToCafe(): void
    {
        // User cafe hanya melihat data cafe-nya sendiri.
        // Super admin (cafe_id kosong) melihat semua.
        static::addGlobalScope('cafe', function (Builder $query) {
            $user = auth()->user();

            if ($user && $user->cafe_id) {
                $query->where($query->getModel()->getTable() . '.cafe_id', $user->cafe_id);
            }
        });

        // Data baru otomatis diberi cafe_id milik user yang login
        static::creating(function ($model) {
            $user = auth()->user();

            if (empty($model->cafe_id) && $user && $user->cafe_id) {
                $model->cafe_id = $user->cafe_id;
            }
        });

        // Data contoh (is_sample) yang diubah pemilik tidak lagi dianggap contoh, supaya
        // "Hapus semua data contoh" tidak menghapus pekerjaan pemilik. Perubahan stok
        // dan stempel waktu tidak dihitung sebagai ubahan pemilik.
        static::updating(function ($model) {
            $attributes = $model->getAttributes();

            if (! array_key_exists('is_sample', $attributes) || ! $attributes['is_sample']) {
                return;
            }

            $changed = array_diff(
                array_keys($model->getDirty()),
                ['is_sample', 'current_stock', 'updated_at', 'deleted_at']
            );

            if ($changed !== []) {
                $model->setAttribute('is_sample', false);
            }
        });
    }

    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }
}