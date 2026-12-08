<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;

/** Pemeriksaan langkah awal "Mulai berjualan", dipakai untuk kembali ke halaman itu setelah menyimpan. */
class Onboarding
{
    public static function menuDone(): bool
    {
        $cafeId = (int) auth()->user()?->cafe_id;

        return $cafeId > 0 && Product::withoutGlobalScopes()
            ->where('cafe_id', $cafeId)
            ->where('is_sample', false)
            ->whereNull('deleted_at')
            ->exists();
    }

    public static function cashierDone(): bool
    {
        $cafeId = (int) auth()->user()?->cafe_id;

        return $cafeId > 0 && User::where('cafe_id', $cafeId)
            ->whereHas('roles', fn ($q) => $q->where('name', 'cashier'))
            ->exists();
    }
}
