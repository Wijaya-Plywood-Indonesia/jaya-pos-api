<?php

namespace Tests\Feature;

use App\Filament\Pages\MulaiBerjualan;
use App\Models\Cafe;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CafeTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SampleDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PENGAMAN: RefreshDatabase menghapus seluruh isi database yang dipakai.
     * Tes ini hanya boleh jalan di SQLite memori, tidak pernah di MySQL project.
     * Pemeriksaan dilakukan sebelum aplikasi dibuat, jadi tidak ada tabel yang tersentuh.
     */
    protected function setUp(): void
    {
        $driver = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        $database = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE');

        if ($driver !== 'sqlite' || $database !== ':memory:') {
            $this->markTestSkipped(
                'Dilewati demi keamanan data: aktifkan DB_CONNECTION=sqlite dan DB_DATABASE=:memory: di phpunit.xml.'
            );
        }

        parent::setUp();

        // Foto contoh tidak boleh menulis ke storage sungguhan
        Storage::fake('public');
    }

    private function cafeWithTemplate(): Cafe
    {
        $cafe = Cafe::create(['name' => 'Kopi Uji', 'slug' => 'kopi-uji']);
        CafeTemplates::apply($cafe, 'kafe-kopi');

        return $cafe;
    }

    public function test_template_memasang_data_contoh_bertanda(): void
    {
        $cafe = $this->cafeWithTemplate();

        $this->assertSame(11, Product::count());
        $this->assertSame(4, Category::count());
        $this->assertSame(4, OptionGroup::count());
        $this->assertSame(8, Ingredient::count());
        $this->assertSame(0, Product::where('is_sample', false)->count());
        $this->assertSame(27, CafeTemplates::sampleCount($cafe->id));
    }

    public function test_mengubah_menu_melepas_tanda_contoh(): void
    {
        $this->cafeWithTemplate();

        Product::where('name', 'Espresso')->first()->update(['price' => 16000]);

        $this->assertFalse((bool) Product::where('name', 'Espresso')->first()->is_sample);
        $this->assertTrue((bool) Product::where('name', 'Americano')->first()->is_sample);
    }

    public function test_mengubah_resep_melepas_tanda_menu(): void
    {
        $this->cafeWithTemplate();

        $product = Product::where('name', 'Cappuccino')->first();
        Recipe::where('product_id', $product->id)->first()->update(['quantity' => 20]);

        $this->assertFalse((bool) $product->fresh()->is_sample);
    }

    public function test_mengubah_pilihan_opsi_melepas_tanda_grup(): void
    {
        $this->cafeWithTemplate();

        Option::where('name', 'Large')->first()->update(['extra_price' => 5000]);

        $this->assertFalse((bool) OptionGroup::where('name', 'Ukuran')->first()->is_sample);
        $this->assertTrue((bool) OptionGroup::where('name', 'Gula')->first()->is_sample);
    }

    public function test_perubahan_stok_tidak_melepas_tanda_bahan(): void
    {
        $this->cafeWithTemplate();

        Ingredient::where('name', 'Biji kopi')->first()->update(['current_stock' => 10]);

        $this->assertTrue((bool) Ingredient::where('name', 'Biji kopi')->first()->is_sample);
    }

    public function test_hapus_contoh_tidak_menyentuh_yang_sudah_diubah(): void
    {
        $cafe = $this->cafeWithTemplate();

        Product::where('name', 'Espresso')->first()->update(['name' => 'Espresso Spesial']);

        $result = CafeTemplates::removeSamples($cafe->id);

        // 10 menu lain dihapus lunak, Espresso Spesial tetap
        $this->assertSame(10, $result['menu']);
        $this->assertSame(1, Product::count());
        $this->assertSame(11, Product::withTrashed()->count());

        // Kategori Kopi, grup Ukuran dan Gula, serta bahan Biji kopi dipakai menu itu
        $this->assertSame(3, $result['kategori']);
        $this->assertSame(1, Category::count());
        $this->assertSame(2, $result['opsi']);
        $this->assertSame(2, OptionGroup::count());
        $this->assertSame(7, $result['bahan']);
        $this->assertSame(['Biji kopi'], Ingredient::pluck('name')->all());

        // 1 kategori + 2 grup opsi + 1 bahan dipertahankan dan tidak lagi bertanda contoh
        $this->assertSame(4, $result['dipertahankan']);
        $this->assertSame(0, CafeTemplates::sampleCount($cafe->id));
    }

    public function test_hapus_semua_bila_tidak_ada_yang_diubah(): void
    {
        $cafe = $this->cafeWithTemplate();

        CafeTemplates::removeSamples($cafe->id);

        $this->assertSame(0, Product::count());
        $this->assertSame(11, Product::withTrashed()->count());
        $this->assertSame(0, Category::count());
        $this->assertSame(0, OptionGroup::count());
        $this->assertSame(0, Ingredient::count());
        $this->assertSame(0, CafeTemplates::sampleCount($cafe->id));

        // Riwayat stok tetap utuh
        $this->assertSame(8, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_langkah_pengaturan_menunggu_tombol_simpan(): void
    {
        $cafe = Cafe::create(['name' => 'Kopi Uji', 'slug' => 'kopi-uji']);

        Role::findOrCreate('owner', 'web');
        $owner = User::create([
            'name' => 'Budi',
            'email' => 'budi@uji.test',
            'password' => 'rahasia-123',
            'pin' => '1234',
            'cafe_id' => $cafe->id,
            'is_active' => true,
        ]);
        $owner->assignRole('owner');

        $this->actingAs($owner);

        $this->assertFalse(MulaiBerjualan::buildSteps()[0]['done']);

        // Mengubah cafe dari tempat lain tidak dihitung sebagai "pengaturan disimpan"
        $cafe->update(['plan' => 'pro']);
        $this->assertFalse(MulaiBerjualan::buildSteps()[0]['done']);

        $cafe->update(['settings_confirmed_at' => now()]);
        $this->assertTrue(MulaiBerjualan::buildSteps()[0]['done']);
    }
}