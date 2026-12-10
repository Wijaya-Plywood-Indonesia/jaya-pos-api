<?php

namespace App\Observers;

use App\Events\DiscountUpdated;
use App\Models\Discount;

class DiscountObserver
{
    public function saved(Discount $discount): void
    {
        // Terpanggil saat create, edit, maupun toggle is_active di tabel Filament
        event(new DiscountUpdated(
            cafeId: (int) $discount->cafe_id,
            discountId: (int) $discount->id,
            action: 'saved',
            discount: [
                'id' => $discount->id,
                'cafe_id' => $discount->cafe_id,
                'name' => $discount->name,
                'code' => $discount->code,
                'type' => $discount->type,
                'value' => $discount->value,
                'min_purchase' => $discount->min_purchase,
                'max_discount' => $discount->max_discount,
                'starts_at' => optional($discount->starts_at)?->toIso8601String(),
                'ends_at' => optional($discount->ends_at)?->toIso8601String(),
                'is_active' => (bool) $discount->is_active,
            ],
        ));
    }

    public function deleted(Discount $discount): void
    {
        event(new DiscountUpdated(
            cafeId: (int) $discount->cafe_id,
            discountId: (int) $discount->id,
            action: 'deleted',
            discount: null,
        ));
    }
}
