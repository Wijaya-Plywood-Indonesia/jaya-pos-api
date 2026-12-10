<?php

namespace App\Filament\Resources\Ingredients\Pages;

use App\Filament\Resources\Ingredients\IngredientResource;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Renderless;

trait AksiBahan
{
    public function daftar(): array
    {
        return IngredientResource::getEloquentQuery()->orderBy('name')->get()->map(fn($i) => [
            'id' => $i->id,
            'name' => $i->name,
            'unit' => str_replace(['<', '>'], '', $i->unit),
            'cost_per_unit' => (float) $i->cost_per_unit,
            'current_stock' => (float) $i->current_stock,
            'min_stock' => (float) $i->min_stock,
            'is_sweetener' => (bool) $i->is_sweetener,
            'movements' => [],
        ])->values()->all();
    }

    #[Renderless]
    public function riwayat(int $id): array
    {
        $b = IngredientResource::getEloquentQuery()->findOrFail($id);
        $rows = StockMovement::where('ingredient_id', $b->id)->latest('id')->limit(60)->get();
        $users = User::whereIn('id', $rows->pluck('created_by')->filter())->pluck('name', 'id');
        $batal = app(StockService::class)->cancelledMap($rows->where('type', 'purchase')->pluck('id'));

        return $rows->map(fn($m) => [
            'id' => $m->id,
            'date' => $m->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            'type' => $m->type === 'purchase_cancel' ? 'cancel' : $m->type,
            'qty' => (float) $m->quantity,
            'cancelled_qty' => $batal[$m->id] ?? 0,
            'unit_cost' => (float) $m->unit_cost,
            'user' => $users[$m->created_by] ?? '-',
            'note' => $m->note,
            'price_revisions' => is_array($m->revisions) ? $m->revisions : [],
        ])->values()->all();
    }

    #[Renderless]
    public function aksi(string $jenis, array $d): array
    {
        $angka = 'nullable|numeric|min:0';
        $cek = Validator::make($d, [
            'name' => in_array($jenis, ['create', 'edit'], true) ? 'required|string|max:255' : 'nullable',
            'unit' => $jenis === 'create' ? 'required|in:g,ml,pcs,porsi,lembar' : 'nullable',
            'qty' => $angka,
            'min' => $angka,
            'total' => $angka,
            'note' => 'nullable|string|max:200',
        ]);

        if ($cek->fails()) {
            $errorMsg = $cek->errors()->first();

            Notification::make()
                ->title('Gagal menyimpan')
                ->body($errorMsg)
                ->danger()
                ->send();

            return ['error' => $errorMsg];
        }

        $stok = app(StockService::class);
        $b = $jenis === 'create' ? null : IngredientResource::getEloquentQuery()->findOrFail($d['id']);
        $qty = (float) ($d['qty'] ?? 0);
        $total = isset($d['total']) ? (float) $d['total'] : null;
        $detail = fn() => [
            'name' => $d['name'],
            'min_stock' => (float) ($d['min'] ?? 0),
            'is_sweetener' => (bool) ($d['sweet'] ?? false),
        ];

        try {
            DB::transaction(function () use ($jenis, $d, $b, $qty, $total, $stok, $detail) {
                $outlet = auth()->user()?->outlet_id;

                match ($jenis) {
                    'create' => tap(
                        Ingredient::create($detail() + [
                            'unit' => $d['unit'],
                            'cost_per_unit' => 0,
                            'current_stock' => 0,
                        ]),
                        fn($baru) => $qty > 0
                            ? $stok->restock($baru, $qty, auth()->id(), $outlet, 'Stok awal', $total ?: null)
                            : null
                    ),

                    'edit' => $b->update($detail()),

                    'restock' => $stok->restock(
                        $b,
                        $qty > 0 ? $qty : throw new \DomainException('Jumlah harus lebih dari 0'),
                        auth()->id(),
                        $outlet,
                        ($d['note'] ?? '') !== '' ? $d['note'] : null,
                        $total
                    ),

                    'edit_purchase' => $this->koreksiPembelian(
                        $b,
                        StockMovement::where('ingredient_id', $b->id)
                            ->where('type', 'purchase')
                            ->findOrFail($d['mov']),
                        $qty,
                        (float) ($total ?? 0),
                        $stok
                    ),

                    'opname' => $stok->adjustTo($b, $qty, auth()->id(), $d['note'] ?? null),

                    'cancel' => $stok->cancelPurchase(
                        StockMovement::where('ingredient_id', $b->id)->findOrFail($d['mov']),
                        $qty,
                        auth()->id(),
                        $d['note'] ?? null
                    ),

                    'delete' => IngredientResource::pemakaian($b)
                        ? throw new \DomainException('Bahan masih dipakai di: ' . implode(', ', array_slice(IngredientResource::pemakaian($b), 0, 6)))
                        : $b->delete(),

                    default => throw new \DomainException('Aksi tidak dikenali.'),
                };
            });
        } catch (\DomainException $e) {
            Notification::make()
                ->title('Tidak dapat diproses')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return ['error' => $e->getMessage()];
        }

        // Notifikasi sukses sudah langsung dipicu oleh FilamentNotification di sisi client agar instan
        return ['data' => $this->daftar()];
    }

    /**
     * Mengoreksi kuantitas dan/atau total harga dari riwayat pembelian yang sudah tercatat,
     * serta menghitung ulang stok berjalan dan HPP rata-rata bahan.
     */
    protected function koreksiPembelian(
        Ingredient $bahan,
        StockMovement $mov,
        float $newQty,
        float $newTotal,
        StockService $stok
    ): void {
        if ($newQty <= 0) {
            throw new \DomainException('Jumlah pembelian harus lebih dari 0.');
        }

        $cancelledMap = $stok->cancelledMap(collect([$mov->id]));
        $cancelledQty = (float) ($cancelledMap[$mov->id] ?? 0);

        if ($newQty <= $cancelledQty) {
            throw new \DomainException('Jumlah baru tidak boleh lebih kecil atau sama dengan jumlah yang sudah dibatalkan.');
        }

        $qtyDelta = $newQty - (float) $mov->quantity;
        $newStockAfter = (float) $bahan->current_stock + $qtyDelta;

        if ($newStockAfter < -0.0001) {
            throw new \DomainException('Pengurangan terlalu besar karena sebagian stok sudah terpakai.');
        }

        $newUnitCost = $newTotal / $newQty;
        $oldActiveQty = (float) $mov->quantity - $cancelledQty;
        $newActiveQty = $newQty - $cancelledQty;

        $oldActiveVal = $oldActiveQty * (float) $mov->unit_cost;
        $newActiveVal = $newActiveQty * $newUnitCost;

        $newTotalStockVal = ((float) $bahan->current_stock * (float) $bahan->cost_per_unit) - $oldActiveVal + $newActiveVal;
        $finalStock = max(0, $newStockAfter);
        $finalAvgCost = $finalStock > 0
            ? max(0, $newTotalStockVal / $finalStock)
            : $newUnitCost;

        $updatePayload = [
            'quantity' => $newQty,
            'unit_cost' => round($newUnitCost, 4),
        ];

        // Simpan jejak revisi kuantitas & harga jika kolom 'revisions' tersedia
        if (Schema::hasColumn('stock_movements', 'revisions')) {
            $revisions = is_array($mov->revisions) ? $mov->revisions : [];
            if (empty($revisions)) {
                $creatorName = $mov->created_by
                    ? (User::where('id', $mov->created_by)->value('name') ?? '-')
                    : '-';

                $revisions[] = [
                    'qty' => (float) $mov->quantity,
                    'unit_cost' => (float) $mov->unit_cost,
                    'date' => $mov->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                    'user' => $creatorName,
                ];
            }

            $revisions[] = [
                'qty' => $newQty,
                'unit_cost' => round($newUnitCost, 4),
                'date' => now('Asia/Jakarta')->format('d M Y H:i'),
                'user' => auth()->user()?->name ?? 'Admin',
            ];

            $updatePayload['revisions'] = $revisions;
        }

        $mov->update($updatePayload);

        $bahan->update([
            'current_stock' => $finalStock,
            'cost_per_unit' => round($finalAvgCost, 4),
        ]);
    }
}
