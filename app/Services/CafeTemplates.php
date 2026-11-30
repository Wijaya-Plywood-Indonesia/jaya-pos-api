<?php

namespace App\Services;

use App\Models\Cafe;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Template usaha untuk cafe baru: kategori, menu, opsi, bahan, dan resep contoh.
 * Semua data contoh bertanda is_sample, jadi bisa dihapus sekaligus tanpa menyentuh data asli.
 * Tanda dilepas otomatis begitu pemilik mengubah item (lihat BelongsToCafe, Option, dan Recipe).
 */
class CafeTemplates
{
    public const TEMPLATES = [
        'kafe-kopi' => [
            'name' => 'Kafe kopi',
            'description' => 'Menu kopi, non-kopi, makanan, dan snack lengkap dengan opsi (ukuran, gula, es), bahan, dan resep contoh. Bisa dihapus sekali klik.',
        ],
        'kosong' => [
            'name' => 'Mulai kosong',
            'description' => 'Tanpa data contoh. Cocok kalau kamu sudah tahu mau mengisi apa.',
        ],
    ];

    public static function apply(Cafe $cafe, string $template): void
    {
        if ($template === 'kafe-kopi') {
            self::kafeKopi($cafe);
        }
    }

    private static function kafeKopi(Cafe $cafe): void
    {
        $cafeId = $cafe->id;

        // Bahan: [nama, satuan, harga per satuan, stok minimum, stok awal, bahan pemanis?]
        $ingredientRows = [
            ['Biji kopi', 'g', 200, 500, 3000, false],
            ['Susu cair', 'ml', 18, 1000, 8000, false],
            ['Gula pasir', 'g', 15, 500, 4000, true],
            ['Sirup karamel', 'ml', 90, 300, 1500, true],
            ['Bubuk matcha', 'g', 600, 100, 500, false],
            ['Teh hitam', 'g', 120, 100, 800, false],
            ['Kentang beku', 'g', 40, 1000, 6000, false],
            ['Roti tawar', 'lembar', 1000, 10, 60, false],
        ];

        $ing = [];

        foreach ($ingredientRows as [$name, $unit, $cost, $min, $stock, $sweet]) {
            $row = Ingredient::withoutGlobalScopes()->create([
                'cafe_id' => $cafeId,
                'name' => $name,
                'unit' => $unit,
                'cost_per_unit' => $cost,
                'min_stock' => $min,
                'current_stock' => $stock,
                'is_sweetener' => $sweet,
                'is_sample' => true,
            ]);

            // Stok awal dicatat di buku besar, sama seperti stok opname biasa
            StockMovement::withoutGlobalScopes()->create([
                'cafe_id' => $cafeId,
                'ingredient_id' => $row->id,
                'type' => 'opname',
                'quantity' => $stock,
                'unit_cost' => $cost,
                'reference_type' => 'opname',
                'note' => 'Stok awal (data contoh)',
            ]);

            $ing[$name] = $row->id;
        }

        // Grup opsi: [wajib dipilih, boleh pilih banyak, daftar pilihan]
        // Setiap pilihan: [nama, tambahan harga, pengaruh ke stok bahan]
        $groupDefs = [
            'Ukuran' => [true, false, [
                ['Regular', 0, []],
                ['Large', 4000, ['stock_multiplier' => 1.3]],
            ]],
            'Gula' => [true, false, [
                ['Normal', 0, []],
                ['Less Sugar', 0, ['sweet_multiplier' => 0.5]],
                ['No Sugar', 0, ['sweet_multiplier' => 0]],
            ]],
            'Es' => [true, false, [
                ['Normal', 0, []],
                ['Less Ice', 0, []],
                ['No Ice', 0, []],
            ]],
            'Topping' => [false, true, [
                ['Extra Shot', 5000, ['extra_ingredients' => [['ingredient_id' => $ing['Biji kopi'], 'quantity' => 9]]]],
                ['Whipped Cream', 4000, []],
            ]],
        ];

        $groups = [];

        foreach ($groupDefs as $name => [$required, $multiple, $options]) {
            $group = OptionGroup::withoutGlobalScopes()->create([
                'cafe_id' => $cafeId,
                'name' => $name,
                'is_required' => $required,
                'is_multiple' => $multiple,
                'is_sample' => true,
            ]);

            // Tanpa event model, supaya pembuatan pilihan tidak melepas tanda contoh grupnya
            Option::withoutEvents(function () use ($group, $options) {
                foreach ($options as $i => [$optionName, $price, $effects]) {
                    Option::create([
                        'option_group_id' => $group->id,
                        'name' => $optionName,
                        'extra_price' => $price,
                        'sort_order' => $i,
                    ] + $effects);
                }
            });

            $groups[$name] = $group->id;
        }

        $categories = [];

        foreach (['Kopi', 'Non-Kopi', 'Makanan', 'Snack'] as $i => $name) {
            $categories[$name] = Category::withoutGlobalScopes()->create([
                'cafe_id' => $cafeId,
                'name' => $name,
                'sort_order' => $i + 1,
                'is_sample' => true,
            ])->id;
        }

        // Menu: [nama, kategori, harga, resep (bahan => takaran per porsi), grup opsi]
        $products = [
            ['Espresso', 'Kopi', 15000, ['Biji kopi' => 18], ['Ukuran', 'Gula']],
            ['Americano', 'Kopi', 18000, ['Biji kopi' => 18], ['Ukuran', 'Gula', 'Es']],
            ['Cappuccino', 'Kopi', 22000, ['Biji kopi' => 18, 'Susu cair' => 120, 'Gula pasir' => 5], ['Ukuran', 'Gula', 'Topping']],
            ['Cafe Latte', 'Kopi', 24000, ['Biji kopi' => 18, 'Susu cair' => 150, 'Gula pasir' => 8], ['Ukuran', 'Gula', 'Es', 'Topping']],
            ['Es Kopi Susu', 'Kopi', 22000, ['Biji kopi' => 18, 'Susu cair' => 100, 'Gula pasir' => 10], ['Ukuran', 'Gula', 'Es', 'Topping']],
            ['Caramel Macchiato', 'Kopi', 28000, ['Biji kopi' => 18, 'Susu cair' => 150, 'Sirup karamel' => 20], ['Ukuran', 'Gula', 'Es', 'Topping']],
            ['Matcha Latte', 'Non-Kopi', 26000, ['Bubuk matcha' => 8, 'Susu cair' => 150, 'Gula pasir' => 10], ['Ukuran', 'Gula', 'Es']],
            ['Teh Tarik Dingin', 'Non-Kopi', 16000, ['Teh hitam' => 6, 'Susu cair' => 80, 'Gula pasir' => 12], ['Ukuran', 'Gula', 'Es']],
            ['Roti Bakar Cokelat', 'Makanan', 18000, ['Roti tawar' => 2], []],
            // Tanpa resep: dianggap stok tidak terbatas
            ['Nasi Goreng', 'Makanan', 28000, [], []],
            ['Kentang Goreng', 'Snack', 17000, ['Kentang beku' => 150], []],
        ];

        foreach ($products as $n => [$name, $category, $price, $recipe, $groupNames]) {
            $product = Product::withoutGlobalScopes()->create([
                'cafe_id' => $cafeId,
                'category_id' => $categories[$category],
                'name' => $name,
                'price' => $price,
                'is_available' => true,
                'sort_order' => $n + 1,
                'is_sample' => true,
            ]);

            if ($groupNames) {
                $product->optionGroups()->attach(array_map(fn ($g) => $groups[$g], $groupNames));
            }

            self::attachSamplePhoto($product);

            // Tanpa event model, supaya pembuatan resep tidak melepas tanda contoh menunya
            Recipe::withoutEvents(function () use ($product, $recipe, $ing) {
                foreach ($recipe as $ingredientName => $quantity) {
                    Recipe::create([
                        'product_id' => $product->id,
                        'ingredient_id' => $ing[$ingredientName],
                        'quantity' => $quantity,
                    ]);
                }
            });
        }
    }

    /** Pasang foto contoh dari resources/sample-images/{nama-menu}.jpg (dilewati kalau file tidak ada). */
    private static function attachSamplePhoto(Product $product): void
    {
        $path = resource_path('sample-images/'.Str::slug($product->name).'.jpg');

        if (! is_file($path)) {
            return;
        }

        try {
            $product->addMedia($path)
                ->preservingOriginal()
                ->toMediaCollection('photo');
        } catch (\Throwable $e) {
            // Foto hanya pemanis; gagal pasang foto tidak boleh menggagalkan pendaftaran cafe
            report($e);
        }
    }

    /**
     * Jumlah data contoh yang masih ada, per jenis.
     *
     * @return array{menu: int, kategori: int, opsi: int, bahan: int}
     */
    public static function sampleBreakdown(int $cafeId): array
    {
        return [
            'menu' => Product::withoutGlobalScopes()->where('cafe_id', $cafeId)->where('is_sample', true)->whereNull('deleted_at')->count(),
            'kategori' => Category::withoutGlobalScopes()->where('cafe_id', $cafeId)->where('is_sample', true)->count(),
            'opsi' => OptionGroup::withoutGlobalScopes()->where('cafe_id', $cafeId)->where('is_sample', true)->count(),
            'bahan' => Ingredient::withoutGlobalScopes()->where('cafe_id', $cafeId)->where('is_sample', true)->whereNull('deleted_at')->count(),
        ];
    }

    /** Jumlah data contoh yang masih ada. */
    public static function sampleCount(int $cafeId): int
    {
        return array_sum(self::sampleBreakdown($cafeId));
    }

    /**
     * Hapus semua data contoh yang belum pernah diubah pemilik.
     *
     * - Menu contoh dihapus lunak (soft delete), jadi masih bisa dipulihkan lewat database.
     * - Kategori, grup opsi, dan bahan yang masih dipakai data milik pemilik (menu, resep, atau
     *   pilihan opsi) dibiarkan, dan tanda contohnya dilepas.
     * - Transaksi lama tidak terpengaruh: struk menyimpan nama dan harga sendiri, dan HPP dihitung
     *   dari buku besar stok.
     *
     * @return array{menu: int, kategori: int, opsi: int, bahan: int, dipertahankan: int}
     */
    public static function removeSamples(int $cafeId): array
    {
        return DB::transaction(function () use ($cafeId) {
            $result = ['menu' => 0, 'kategori' => 0, 'opsi' => 0, 'bahan' => 0, 'dipertahankan' => 0];

            // 1) Menu contoh yang belum diubah (resep, foto, dan hubungan opsinya dibiarkan agar bisa dipulihkan)
            $products = Product::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->where('is_sample', true)
                ->whereNull('deleted_at')
                ->get();

            foreach ($products as $product) {
                $product->delete();
                $result['menu']++;
            }

            // 2) Kategori contoh yang tidak dipakai menu lain
            $usedCategories = Product::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->whereNull('deleted_at')
                ->whereNotNull('category_id')
                ->pluck('category_id')
                ->all();

            $result['kategori'] = Category::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->where('is_sample', true)
                ->whereNotIn('id', $usedCategories)
                ->delete();

            // 3) Grup opsi contoh yang tidak dipakai menu lain (pilihannya ikut terhapus)
            $usedGroups = DB::table('option_group_product as ogp')
                ->join('products as p', 'p.id', '=', 'ogp.product_id')
                ->where('p.cafe_id', $cafeId)
                ->whereNull('p.deleted_at')
                ->pluck('ogp.option_group_id')
                ->all();

            $result['opsi'] = OptionGroup::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->where('is_sample', true)
                ->whereNotIn('id', $usedGroups)
                ->delete();

            // 4) Bahan contoh yang tidak dipakai resep menu lain maupun pilihan opsi yang tersisa
            $usedByRecipes = DB::table('recipes as r')
                ->join('products as p', 'p.id', '=', 'r.product_id')
                ->where('p.cafe_id', $cafeId)
                ->whereNull('p.deleted_at')
                ->pluck('r.ingredient_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $remainingGroupIds = OptionGroup::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->pluck('id')
                ->all();

            $usedByOptions = Option::query()
                ->whereIn('option_group_id', $remainingGroupIds)
                ->get(['id', 'extra_ingredients'])
                ->flatMap(fn (Option $option) => $option->extra_ingredients ?? [])
                ->pluck('ingredient_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $ingredients = Ingredient::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)
                ->where('is_sample', true)
                ->whereNull('deleted_at')
                ->whereNotIn('id', array_merge($usedByRecipes, $usedByOptions))
                ->get();

            // Bahan dihapus lunak (soft delete), jadi riwayat stoknya tetap utuh
            foreach ($ingredients as $ingredient) {
                $ingredient->delete();
                $result['bahan']++;
            }

            // 5) Yang tersisa karena dipakai data pemilik: lepas tanda contohnya
            $kept = Category::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)->where('is_sample', true)
                ->update(['is_sample' => false]);

            $kept += OptionGroup::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)->where('is_sample', true)
                ->update(['is_sample' => false]);

            $kept += Ingredient::withoutGlobalScopes()
                ->where('cafe_id', $cafeId)->where('is_sample', true)->whereNull('deleted_at')
                ->update(['is_sample' => false]);

            $result['dipertahankan'] = $kept;

            return $result;
        });
    }
}