<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Option;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Semua perubahan stok bahan lewat sini, dan selalu dicatat di buku besar (stock_movements).
 * Kolom ingredients.current_stock hanya salinan hasil jumlah buku besar.
 */
class StockService
{
    /**
     * Pemakaian bahan sebuah pesanan: [ingredient_id => jumlah].
     *
     * Resep menu x jumlah porsi, disesuaikan pilihan menu:
     * - stock_multiplier mengalikan semua bahan resep (Large)
     * - sweet_multiplier mengalikan bahan pemanis saja (Less Sugar, No Sugar)
     * - extra_ingredients menambah bahan lain (extra shot, boba)
     */
    public function consumption(Order $order): array
    {
        $order->loadMissing('items.options');

        $productIds = $order->items->pluck('product_id')->filter()->unique()->all();
        $recipes = Recipe::whereIn('product_id', $productIds)->with('ingredient')->get()->groupBy('product_id');

        $optionIds = $order->items
            ->flatMap(fn($item) => $item->options->pluck('option_id'))
            ->filter()
            ->unique()
            ->all();
        $options = Option::whereIn('id', $optionIds)->get()->keyBy('id');

        $use = [];

        foreach ($order->items as $item) {
            // Menunya sudah dihapus: tidak ada resep yang bisa dipakai
            if (! $item->product_id) {
                continue;
            }

            $selected = $item->options
                ->map(fn($o) => $o->option_id ? $options->get($o->option_id) : null)
                ->filter();

            $allMult = $selected->reduce(fn($carry, $o) => $carry * (float) $o->stock_multiplier, 1.0);
            $sweetMult = $selected->reduce(fn($carry, $o) => $carry * (float) $o->sweet_multiplier, 1.0);

            foreach ($recipes->get($item->product_id, collect()) as $line) {
                $ingredient = $line->ingredient;

                if (! $ingredient || $ingredient->trashed()) {
                    continue;
                }

                $qty = $line->quantity
                    * $allMult
                    * ($ingredient->is_sweetener ? $sweetMult : 1.0)
                    * $item->quantity;

                $use[$line->ingredient_id] = ($use[$line->ingredient_id] ?? 0) + $qty;
            }

            foreach ($selected as $option) {
                foreach ($option->extra_ingredients ?? [] as $extra) {
                    $id = (int) ($extra['ingredient_id'] ?? 0);
                    $qty = (float) ($extra['quantity'] ?? 0);

                    if ($id > 0 && $qty > 0) {
                        $use[$id] = ($use[$id] ?? 0) + $qty * $item->quantity;
                    }
                }
            }
        }

        return array_filter($use, fn($q) => $q > 0);
    }

    /**
     * Kurangi stok sesuai pesanan. Dipanggil sekali saat pesanan pertama kali diterima server.
     * Stok boleh menjadi negatif: transaksi sudah terjadi dan dibayar, jadi tidak boleh ditolak.
     */
    public function deductForOrder(Order $order): void
    {
        $use = $this->consumption($order);

        if (! $use) {
            return;
        }

        $ingredients = Ingredient::withoutGlobalScopes()
            ->where('cafe_id', $order->cafe_id)
            ->whereIn('id', array_keys($use))
            ->get()
            ->keyBy('id');

        foreach ($use as $ingredientId => $qty) {
            $ingredient = $ingredients->get($ingredientId);

            if (! $ingredient) {
                continue;
            }

            $qty = round($qty, 3);

            StockMovement::withoutGlobalScopes()->create([
                'cafe_id' => $order->cafe_id,
                'outlet_id' => $order->outlet_id,
                'ingredient_id' => $ingredient->id,
                'type' => 'sale',
                'quantity' => -$qty,
                'unit_cost' => $ingredient->cost_per_unit,
                'reference_type' => 'order',
                'reference_id' => $order->id,
                'created_by' => $order->cashier_id,
            ]);

            $ingredient->decrement('current_stock', $qty);
        }
    }

    /**
     * Beli stok: menambah stok, mencatat pembelian (biaya), dan satu baris buku besar.
     *
     * Bila $totalPrice (total uang yang dibayar) diisi, harga per satuan bahan dihitung ulang sebagai
     * rata-rata tertimbang antara stok yang masih ada (berharga lama) dan stok yang baru dibeli:
     *   harga baru = (stok lama x harga lama + jumlah beli x harga beli) / (stok lama + jumlah beli)
     * Bila kosong, harga bahan tidak berubah (perilaku lama).
     */
    public function restock(
        Ingredient $ingredient,
        float $quantity,
        int $userId,
        ?int $outletId = null,
        ?string $note = null,
        ?float $totalPrice = null,
    ): Purchase {
        return DB::transaction(function () use ($ingredient, $quantity, $userId, $outletId, $note, $totalPrice) {
            $oldCost = (float) $ingredient->cost_per_unit;
            $auto = null;

            if ($totalPrice !== null && $quantity > 0) {
                $unitCost = round($totalPrice / $quantity, 2);
                $total = (int) round($totalPrice);

                // Stok minus atau harga lama 0 tidak ikut dihitung: harga baru langsung dipakai
                $stockBefore = $oldCost > 0 ? max(0.0, (float) $ingredient->current_stock) : 0.0;
                $average = ($stockBefore * $oldCost + $quantity * $unitCost) / ($stockBefore + $quantity);

                $ingredient->update(['cost_per_unit' => round($average, 2)]);

                $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
                $u = $ingredient->unit;
                $auto = 'Beli ' . $fmt($quantity) . ' ' . $u . ' seharga Rp ' . $fmt($unitCost) . '/' . $u
                    . '. Harga rata-rata Rp ' . $fmt($oldCost) . ' menjadi Rp ' . $fmt(round($average, 2)) . '/' . $u
                    . ($stockBefore > 0
                        ? ' (stok lama ' . $fmt($stockBefore) . ' ' . $u . ' x Rp ' . $fmt($oldCost) . ' dirata-rata dengan pembelian ini)'
                        : ' (stok lama kosong, jadi memakai harga beli)');
            } else {
                $unitCost = $oldCost;
                $total = (int) round($quantity * $unitCost);
            }

            $purchase = Purchase::withoutGlobalScopes()->create([
                'cafe_id' => $ingredient->cafe_id,
                'outlet_id' => $outletId,
                'user_id' => $userId,
                'purchased_at' => now(),
                'total' => $total,
                'note' => $note,
            ]);

            $purchase->items()->create([
                'ingredient_id' => $ingredient->id,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'subtotal' => $total,
            ]);

            StockMovement::withoutGlobalScopes()->create([
                'cafe_id' => $ingredient->cafe_id,
                'outlet_id' => $outletId,
                'ingredient_id' => $ingredient->id,
                'type' => 'purchase',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reference_type' => 'purchase',
                'reference_id' => (string) $purchase->id,
                'note' => \Illuminate\Support\Str::limit(trim(($auto ?? '') . ($note ? ' Catatan: ' . $note : '')), 480, '') ?: null,
                'created_by' => $userId,
            ]);

            $ingredient->increment('current_stock', $quantity);

            return $purchase;
        });
    }

    /**
     * Koreksi kuantitas dan/atau total harga dari satu catatan pembelian yang sudah ada:
     * - Memperbarui kuantitas & harga satuan pada baris stock_movements bertipe 'purchase'
     * - Menyimpan jejak revisi (revisions) jika kolom tersedia
     * - Menyelaraskan purchase_items dan total nota pada purchases jika terkait
     * - Menghitung ulang stok berjalan dan HPP rata-rata bahan secara aman
     *
     * @throws \DomainException
     */
    public function correctPurchase(
        Ingredient $ingredient,
        StockMovement $purchaseMovement,
        float $newQuantity,
        float $newTotalPrice,
        ?int $userId = null,
    ): StockMovement {
        return DB::transaction(function () use ($ingredient, $purchaseMovement, $newQuantity, $newTotalPrice, $userId) {
            $lockedIngredient = Ingredient::withoutGlobalScopes()->lockForUpdate()->findOrFail($ingredient->id);
            $original = StockMovement::withoutGlobalScopes()
                ->where('ingredient_id', $lockedIngredient->id)
                ->lockForUpdate()
                ->findOrFail($purchaseMovement->id);

            if ($original->type !== 'purchase' || (float) $original->quantity <= 0) {
                throw new \DomainException('Hanya catatan Beli stok yang bisa dikoreksi.');
            }

            $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
            $newQty = round($newQuantity, 3);

            if ($newQty <= 0) {
                throw new \DomainException('Jumlah pembelian harus lebih dari 0.');
            }

            if ($newTotalPrice < 0) {
                throw new \DomainException('Total harga pembelian tidak boleh negatif.');
            }

            $cancelledQty = (float) ($this->cancelledMap([$original->id])[$original->id] ?? 0);

            if ($newQty <= $cancelledQty) {
                throw new \DomainException(
                    'Jumlah baru tidak boleh lebih kecil atau sama dengan jumlah yang sudah dibatalkan (' . $fmt($cancelledQty) . ' ' . $lockedIngredient->unit . ').'
                );
            }

            $oldQty = (float) $original->quantity;
            $oldUnitCost = (float) $original->unit_cost;
            $qtyDelta = round($newQty - $oldQty, 3);
            $stockNow = (float) $lockedIngredient->current_stock;
            $stockAfter = round($stockNow + $qtyDelta, 3);

            if ($stockAfter < -0.0001) {
                throw new \DomainException(
                    'Pengurangan terlalu besar karena stok tersisa hanya ' . $fmt($stockNow) . ' ' . $lockedIngredient->unit . '.'
                );
            }

            $newUnitCost = round($newTotalPrice / $newQty, 2);
            $oldActiveQty = max(0.0, $oldQty - $cancelledQty);
            $newActiveQty = max(0.0, $newQty - $cancelledQty);

            $oldActiveValue = $oldActiveQty * $oldUnitCost;
            $newActiveValue = $newActiveQty * $newUnitCost;

            $finalStock = max(0.0, $stockAfter);
            $costNow = (float) $lockedIngredient->cost_per_unit;

            if ($finalStock > 0) {
                $totalStockValueAfter = max(0.0, ($stockNow * $costNow) - $oldActiveValue + $newActiveValue);
                $finalAvgCost = round($totalStockValueAfter / $finalStock, 2);
            } else {
                $finalAvgCost = $newUnitCost;
            }

            $updatePayload = [
                'quantity' => $newQty,
                'unit_cost' => $newUnitCost,
            ];

            if (Schema::hasColumn('stock_movements', 'revisions')) {
                $revisions = is_array($original->revisions) ? $original->revisions : [];

                if (empty($revisions)) {
                    $creatorName = $original->created_by
                        ? (User::where('id', $original->created_by)->value('name') ?? '-')
                        : '-';

                    $revisions[] = [
                        'qty' => $oldQty,
                        'unit_cost' => $oldUnitCost,
                        'date' => $original->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                        'user' => $creatorName,
                    ];
                }

                $editorId = $userId ?? auth()->id();
                $editorName = $editorId
                    ? (User::where('id', $editorId)->value('name') ?? (auth()->user()?->name ?? 'Admin'))
                    : 'Admin';

                $revisions[] = [
                    'qty' => $newQty,
                    'unit_cost' => $newUnitCost,
                    'date' => now('Asia/Jakarta')->format('d M Y H:i'),
                    'user' => $editorName,
                ];

                $updatePayload['revisions'] = $revisions;
            }

            $original->update($updatePayload);

            // Sinkronkan baris item & total pada Purchase jika catatan pembelian ini berasal dari Purchase
            if ($original->reference_type === 'purchase' && $original->reference_id) {
                $purchase = Purchase::withoutGlobalScopes()->find($original->reference_id);

                if ($purchase) {
                    $item = $purchase->items()->where('ingredient_id', $lockedIngredient->id)->first();

                    if ($item) {
                        $item->update([
                            'quantity' => $newQty,
                            'unit_cost' => $newUnitCost,
                            'subtotal' => (int) round($newQty * $newUnitCost),
                        ]);
                    }

                    $purchase->update([
                        'total' => (int) $purchase->items()->sum('subtotal'),
                    ]);
                }
            }

            $lockedIngredient->update([
                'current_stock' => $finalStock,
                'cost_per_unit' => $finalAvgCost,
            ]);

            $ingredient->refresh();

            return $original->fresh();
        });
    }

    /**
     * Hitung stok dan harga rata-rata setelah sebagian pembelian dibatalkan.
     * Nilai pembelian dikeluarkan dari nilai stok pada harga belinya sendiri:
     *   harga baru = (stok x rata-rata - batal x harga beli) / (stok - batal)
     * Bila stok habis, harga rata-rata dibiarkan seperti semula (tidak ada pembagi).
     * Dipakai bersama oleh pratinjau di form dan proses pembatalan, supaya angkanya selalu sama.
     *
     * @return array{0: float, 1: float} [stok setelah batal, harga rata-rata setelah batal]
     */
    public static function hitungBatalBeli(float $stock, float $cost, float $quantity, float $purchaseUnitCost): array
    {
        $remaining = round($stock - $quantity, 3);

        if ($remaining <= 0) {
            return [max(0.0, $remaining), $cost];
        }

        $value = $stock * $cost - $quantity * $purchaseUnitCost;

        return [$remaining, round(max(0.0, $value / $remaining), 2)];
    }

    /**
     * Jumlah yang sudah dibatalkan per catatan pembelian: [id catatan => jumlah].
     *
     * @param  iterable<int|string>  $movementIds
     * @return array<int|string, float>
     */
    public function cancelledMap(iterable $movementIds): array
    {
        $ids = collect($movementIds)->map(fn($id) => (string) $id)->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return StockMovement::withoutGlobalScopes()
            ->where('type', 'purchase_cancel')
            ->where('reference_type', 'stock_movement')
            ->whereIn('reference_id', $ids->all())
            ->selectRaw('reference_id, SUM(ABS(quantity)) as total')
            ->groupBy('reference_id')
            ->pluck('total', 'reference_id')
            ->map(fn($v) => (float) $v)
            ->all();
    }

    /**
     * Pembelian terbaru yang masih punya sisa untuk dibatalkan. Tiap item punya atribut `sisa`.
     */
    public function cancellablePurchases(Ingredient $ingredient, int $limit = 30)
    {
        $rows = StockMovement::withoutGlobalScopes()
            ->where('ingredient_id', $ingredient->id)
            ->where('type', 'purchase')
            ->where('quantity', '>', 0)
            ->latest('id')
            ->limit($limit)
            ->get();

        $cancelled = $this->cancelledMap($rows->pluck('id'));

        return $rows
            ->each(fn($r) => $r->setAttribute('sisa', round($r->quantity - ($cancelled[$r->id] ?? 0), 3)))
            ->filter(fn($r) => $r->sisa > 0)
            ->values();
    }

    /**
     * Batalkan seluruh atau sebagian satu pembelian: stok dikurangi, harga rata-rata dihitung ulang,
     * dan catatan pembelian (biaya) ikut dikurangi. Catatan asli tidak dihapus. Yang dibuat adalah satu
     * baris baru bertipe purchase_cancel yang menunjuk ke catatan asli lewat reference_id.
     *
     * @throws \DomainException bila pembelian tidak bisa dibatalkan (sudah dibatalkan, atau stok sudah terpakai)
     */
    public function cancelPurchase(StockMovement $purchaseMovement, float $quantity, int $userId, ?string $reason = null): StockMovement
    {
        return DB::transaction(function () use ($purchaseMovement, $quantity, $userId, $reason) {
            // Kunci bahan dan catatan asli supaya tidak bentrok dengan kasir atau pembatalan ganda
            $ingredient = Ingredient::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchaseMovement->ingredient_id);
            $original = StockMovement::withoutGlobalScopes()->lockForUpdate()->findOrFail($purchaseMovement->id);

            if ($original->type !== 'purchase' || $original->quantity <= 0) {
                throw new \DomainException('Hanya catatan Beli stok yang bisa dibatalkan.');
            }

            $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
            $quantity = round($quantity, 3);
            $remaining = round($original->quantity - ($this->cancelledMap([$original->id])[$original->id] ?? 0), 3);

            if ($remaining <= 0) {
                throw new \DomainException('Pembelian ini sudah dibatalkan seluruhnya.');
            }

            if ($quantity <= 0 || $quantity > $remaining) {
                throw new \DomainException('Jumlah yang dibatalkan harus antara 0 dan ' . $fmt($remaining) . ' ' . $ingredient->unit . '.');
            }

            $stockNow = (float) $ingredient->current_stock;

            if ($quantity > $stockNow) {
                throw new \DomainException(
                    'Stok sekarang hanya ' . $fmt($stockNow) . ' ' . $ingredient->unit
                        . ', lebih kecil dari jumlah yang dibatalkan. Sebagian sudah terpakai, gunakan Koreksi stok.'
                );
            }

            $costNow = (float) $ingredient->cost_per_unit;
            [$stockAfter, $costAfter] = self::hitungBatalBeli($stockNow, $costNow, $quantity, (float) $original->unit_cost);

            // Kurangi catatan pembelian (biaya) sebanding dengan jumlah yang dibatalkan
            $purchase = Purchase::withoutGlobalScopes()->find($original->reference_id);

            if ($purchase) {
                $item = $purchase->items()->where('ingredient_id', $ingredient->id)->first();

                if ($item) {
                    $newQty = max(0.0, round((float) $item->quantity - $quantity, 3));
                    $item->update([
                        'quantity' => $newQty,
                        'subtotal' => (int) round($newQty * (float) $item->unit_cost),
                    ]);
                }

                $purchase->update(['total' => (int) $purchase->items()->sum('subtotal')]);
            }

            $u = $ingredient->unit;
            $money = fn(float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
            $auto = 'Batal beli ' . $fmt($quantity) . ' ' . $u . ' dari pembelian Rp ' . $money((float) $original->unit_cost) . '/' . $u
                . '. Harga rata-rata Rp ' . $money($costNow) . ' menjadi Rp ' . $money($costAfter) . '/' . $u . '.';

            $movement = StockMovement::withoutGlobalScopes()->create([
                'cafe_id' => $ingredient->cafe_id,
                'outlet_id' => $original->outlet_id,
                'ingredient_id' => $ingredient->id,
                'type' => 'purchase_cancel',
                'quantity' => -$quantity,
                'unit_cost' => $original->unit_cost,
                'reference_type' => 'stock_movement',
                'reference_id' => (string) $original->id,
                'note' => \Illuminate\Support\Str::limit(trim($auto . ($reason ? ' Alasan: ' . $reason : '')), 480, '') ?: null,
                'created_by' => $userId,
            ]);

            $ingredient->update(['cost_per_unit' => $costAfter]);
            $ingredient->decrement('current_stock', $quantity);

            return $movement;
        });
    }

    /** Koreksi stok (stok opname): samakan stok sistem dengan hasil hitung di rak. */
    public function adjustTo(Ingredient $ingredient, float $actual, int $userId, ?string $note = null): void
    {
        DB::transaction(function () use ($ingredient, $actual, $userId, $note) {
            $delta = round($actual - (float) $ingredient->current_stock, 3);

            if ($delta == 0.0) {
                return;
            }

            StockMovement::withoutGlobalScopes()->create([
                'cafe_id' => $ingredient->cafe_id,
                'ingredient_id' => $ingredient->id,
                'type' => 'opname',
                'quantity' => $delta,
                'unit_cost' => $ingredient->cost_per_unit,
                'reference_type' => 'opname',
                'note' => $note,
                'created_by' => $userId,
            ]);

            $ingredient->update(['current_stock' => $actual]);
        });
    }
}
