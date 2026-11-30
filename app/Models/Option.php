<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Option extends Model
{
    protected $guarded = [];

    protected $casts = [
        'extra_price' => 'integer',
        'stock_multiplier' => 'float',
        'sweet_multiplier' => 'float',
        'extra_ingredients' => 'array',
    ];

    protected static function booted(): void
    {
        // Pilihan diubah, ditambah, atau dihapus pemilik: grupnya bukan data contoh lagi
        $release = function (Option $option) {
            OptionGroup::withoutGlobalScopes()
                ->whereKey($option->option_group_id)
                ->where('is_sample', true)
                ->update(['is_sample' => false]);
        };

        static::saved($release);
        static::deleted($release);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'option_group_id');
    }
}