<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recipe extends Model
{
    // Tabel recipes tidak punya created_at / updated_at
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
    ];

    protected static function booted(): void
    {
        // Resep diubah, ditambah, atau dihapus pemilik: menunya bukan data contoh lagi
        $release = function (Recipe $recipe) {
            Product::withoutGlobalScopes()
                ->whereKey($recipe->product_id)
                ->where('is_sample', true)
                ->update(['is_sample' => false]);
        };

        static::saved($release);
        static::deleted($release);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class)->withTrashed();
    }
}