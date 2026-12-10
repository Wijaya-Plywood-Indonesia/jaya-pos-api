<?php

namespace App\Filament\Resources\Ingredients\Pages;

use App\Filament\Resources\Ingredients\IngredientResource;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

trait PopupBahan
{
    public ?string $popup = null;
    public ?int $bahanId = null;
    public ?int $movId = null;
    public array $f = [];

    public function bahan(): ?Ingredient
    {
        return $this->bahanId ? IngredientResource::getEloquentQuery()->findOrFail($this->bahanId) : null;
    }

    public function buka(string $popup, ?int $id = null, ?int $movId = null): void
    {
        $this->resetValidation();
        [$this->popup, $this->bahanId, $this->movId] = [$popup, $id, $movId];
        $b = $this->bahan();
        $mult = in_array($b?->unit, ['g', 'ml'], true) ? '1000' : '1';

        $this->f = match ($popup) {
            'create' => ['name' => '', 'unit' => 'g', 'unit_lain' => '', 'min' => 1, 'mult' => '1000', 'sweet' => false, 'qty' => '', 'total' => ''],
            'edit' => ['name' => $b->name, 'min' => $b->min_stock / $mult, 'mult' => $mult, 'sweet' => (bool) $b->is_sweetener],
            'restock' => ['qty' => '', 'mult' => $mult, 'mode' => 'per_unit', 'price' => '', 'note' => ''],
            'opname' => ['qty' => $b->current_stock / $mult, 'mult' => $mult, 'note' => ''],
            'cancel' => ['qty' => '', 'mult' => $mult, 'note' => ''],
            default => [],
        };
    }

    public function updatedFUnit(string $unit): void
    {
        $this->f['mult'] = in_array($unit, ['g', 'ml'], true) ? '1000' : '1';
    }

    public function tutup(): void
    {
        // Popup di atas drawer kembali ke drawer
        $this->popup = in_array($this->popup, ['opname', 'cancel'], true) ? 'history' : null;
    }

    public function simpan(): void
    {
        $angka = 'nullable|numeric|min:0';
        $this->validate(match ($this->popup) {
            'create' => ['f.name' => 'required|max:255', 'f.unit_lain' => 'required_if:f.unit,lainnya|max:20', 'f.min' => $angka, 'f.qty' => $angka, 'f.total' => $angka],
            'edit' => ['f.name' => 'required|max:255', 'f.min' => $angka],
            'restock' => ['f.qty' => 'required|numeric|min:0.001', 'f.price' => $angka, 'f.note' => 'nullable|max:200'],
            'opname' => ['f.qty' => 'required|numeric|min:0', 'f.note' => 'required|max:200'],
            'cancel' => ['f.qty' => 'required|numeric|min:0.001', 'f.note' => 'required|max:200'],
            default => [],
        }, [], ['f.name' => 'nama', 'f.qty' => 'jumlah', 'f.note' => 'catatan', 'f.unit_lain' => 'nama satuan']);

        $f = $this->f;
        $b = $this->bahan();
        $stok = app(StockService::class);
        $qty = (float) ($f['qty'] ?? 0) * (float) ($f['mult'] ?? 1);

        try {
            switch ($this->popup) {
                case 'create':
                    DB::transaction(function () use ($f, $qty, $stok) {
                        $baru = Ingredient::create([
                            'name' => $f['name'],
                            'unit' => $f['unit'] === 'lainnya' ? mb_strtolower(trim($f['unit_lain'])) : $f['unit'],
                            'min_stock' => (float) $f['min'] * (float) $f['mult'],
                            'is_sweetener' => $f['sweet'],
                            'cost_per_unit' => 0,
                            'current_stock' => 0,
                        ]);
                        if ($qty > 0) {
                            $stok->restock($baru, $qty, auth()->id(), auth()->user()?->outlet_id, 'Stok awal', filled($f['total']) ? (float) $f['total'] : null);
                        }
                    });
                    break;
                case 'edit':
                    $b->update(['name' => $f['name'], 'min_stock' => (float) $f['min'] * (float) $f['mult'], 'is_sweetener' => $f['sweet']]);
                    break;
                case 'restock':
                    $total = filled($f['price']) ? (float) $f['price'] * ($f['mode'] === 'total' ? 1 : (float) $f['qty']) : null;
                    $stok->restock($b, $qty, auth()->id(), auth()->user()?->outlet_id, $f['note'] ?: null, $total);
                    break;
                case 'opname':
                    $stok->adjustTo($b, $qty, auth()->id(), $f['note']);
                    break;
                case 'cancel':
                    $mov = StockMovement::where('ingredient_id', $b->id)->findOrFail($this->movId);
                    $stok->cancelPurchase($mov, $qty, auth()->id(), $f['note']);
                    break;
                case 'delete':
                    if ($dipakai = IngredientResource::pemakaian($b)) {
                        $this->addError('f', 'Masih dipakai di: ' . implode(', ', array_slice($dipakai, 0, 6)));
                        return;
                    }
                    $b->delete();
                    break;
            }
        } catch (\DomainException $e) {
            $this->addError('f', $e->getMessage());
            return;
        }

        $this->tutup();
        $this->dispatch('toast', pesan: 'Berhasil disimpan');
    }
}
