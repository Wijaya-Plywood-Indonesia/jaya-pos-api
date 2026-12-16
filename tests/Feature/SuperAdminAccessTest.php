<?php

namespace Tests\Feature;

use App\Models\Cafe;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PENGAMAN: RefreshDatabase menghapus seluruh isi database yang dipakai.
     * Tes ini hanya boleh jalan di SQLite memori, tidak pernah di MySQL project.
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
    }

    private function user(array $attributes = []): User
    {
        return User::create($attributes + [
            'name' => 'Uji',
            'email' => 'uji' . uniqid() . '@uji.test',
            'password' => 'rahasia-123',
            'is_active' => true,
        ]);
    }

    public function test_user_tanpa_cafe_dan_tanpa_peran_tidak_bisa_masuk_panel(): void
    {
        $user = $this->user();

        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_super_admin_dengan_peran_bisa_masuk_panel(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = $this->user();
        $user->assignRole('super_admin');

        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_super_admin_nonaktif_ditolak(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = $this->user(['is_active' => false]);
        $user->assignRole('super_admin');

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_peran_super_admin_pada_user_cafe_tidak_memberi_hak_super_admin(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $cafe = Cafe::create(['name' => 'Kopi Uji', 'slug' => 'kopi-uji']);
        $user = $this->user(['cafe_id' => $cafe->id]);
        $user->assignRole('super_admin');

        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_rahasia_mfa_tidak_ikut_saat_model_diserialisasi(): void
    {
        $user = $this->user();
        $user->forceFill(['app_authentication_secret' => 'RAHASIA', 'app_authentication_recovery_codes' => ['a', 'b']])->save();

        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('app_authentication_recovery_codes', $user->fresh()->toArray());
        $this->assertSame('RAHASIA', $user->fresh()->getAppAuthenticationSecret());
    }

    public function test_perintah_reset_mfa_menghapus_rahasia(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = $this->user(['email' => 'root@uji.test']);
        $user->assignRole('super_admin');
        $user->forceFill(['app_authentication_secret' => 'RAHASIA'])->save();

        $this->artisan('admin:mfa-reset', ['email' => 'root@uji.test', '--force' => true])->assertExitCode(0);

        $this->assertNull($user->fresh()->app_authentication_secret);
    }
}
