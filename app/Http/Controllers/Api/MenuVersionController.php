<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Cafe;
use App\Models\DiningTable;
use App\Models\Discount;
use App\Models\Ingredient;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Recipe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kode versi menu: berubah bila katalog, harga, opsi, resep, stok, atau pengaturan cafe berubah.
 * Aplikasi kasir mengeceknya berkala dan mengunduh menu penuh hanya saat kodenya berbeda.
 */
class MenuVersionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cafeId = $request->user()->cafe_id;

        $parts = [];

        foreach ([Product::class, Category::class, OptionGroup::class, Discount::class, DiningTable::class, Ingredient::class] as $model) {
            $parts[] = $this->sig(fn () => $model::withoutGlobalScopes()->where('cafe_id', $cafeId));
        }

        $parts[] = $this->sig(fn () => Option::withoutGlobalScopes()
            ->whereIn('option_group_id', OptionGroup::withoutGlobalScopes()->where('cafe_id', $cafeId)->select('id')));
        $parts[] = $this->sig(fn () => Recipe::withoutGlobalScopes()
            ->whereIn('product_id', Product::withoutGlobalScopes()->where('cafe_id', $cafeId)->select('id')));
        $parts[] = $this->sig(fn () => Cafe::withoutGlobalScopes()->where('id', $cafeId));

        return response()->json(['v' => md5(implode('|', $parts))]);
    }

    private function sig(callable $query): string
    {
        try {
            $q = $query();

            return $q->count() . ':' . $q->max('updated_at');
        } catch (\Throwable) {
            return 'x';
        }
    }
}
