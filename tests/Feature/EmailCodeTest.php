<?php

namespace Tests\Feature;

use App\Mail\KodeEmail;
use App\Models\Cafe;
use App\Models\User;
use App\Services\EmailCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fitur kode email dinyalakan untuk test ini
        config(['jaya.email_codes' => true]);
    }

    private function registrasi(): void
    {
        $this->post('/daftar', [
            'cafe_name' => 'Kopi Uji',
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'pin' => '1234',
            'template' => 'kafe-kopi',
            'terms' => '1',
        ]);
    }

    /** Ambil kode terakhir yang dikirim lewat email (Mail::fake harus aktif) */
    private function kodeTerkirim(string $purpose): string
    {
        $code = null;
        Mail::assertSent(KodeEmail::class, function (KodeEmail $m) use (&$code, $purpose) {
            if ($m->purpose === $purpose) {
                $code = $m->code;
            }

            return true;
        });

        return (string) $code;
    }

    public function test_pendaftaran_mengirim_kode_dan_belum_terverifikasi(): void
    {
        Mail::fake();

        $this->registrasi();

        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNull($owner->email_verified_at);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->kodeTerkirim(EmailCodeService::VERIFY));
        // Yang tersimpan hanya hash, bukan kodenya
    }

    public function test_kode_benar_memverifikasi_dan_kode_salah_ditolak(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $kode = $this->kodeTerkirim(EmailCodeService::VERIFY);
        $salah = $kode === '000000' ? '111111' : '000000';

        $this->actingAs($owner)->post('/verifikasi', ['code' => $salah])->assertSessionHasErrors('code');
        $this->assertNull($owner->fresh()->email_verified_at);

        $this->actingAs($owner)->post('/verifikasi', ['code' => $kode])->assertRedirect('/admin/mulai');
        $this->assertNotNull($owner->fresh()->email_verified_at);
    }

    public function test_salah_lima_kali_mematikan_kode(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $kode = $this->kodeTerkirim(EmailCodeService::VERIFY);
        $salah = $kode === '000000' ? '111111' : '000000';

        for ($i = 0; $i < EmailCodeService::MAX_ATTEMPTS; $i++) {
            $this->actingAs($owner)->post('/verifikasi', ['code' => $salah]);
        }

        // Kode yang benar pun sudah tidak berlaku
        $this->actingAs($owner)->post('/verifikasi', ['code' => $kode])->assertSessionHasErrors('code');
        $this->assertNull($owner->fresh()->email_verified_at);
    }

    public function test_kode_kedaluwarsa_ditolak(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $kode = $this->kodeTerkirim(EmailCodeService::VERIFY);

        DB::table('email_codes')->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($owner)->post('/verifikasi', ['code' => $kode])->assertSessionHasErrors('code');
    }

    public function test_kirim_ulang_dibatasi_jeda(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();

        $this->actingAs($owner)->post('/verifikasi/kirim-ulang')->assertSessionHasErrors('code');
        Mail::assertSentCount(1);
    }

    public function test_owner_belum_verifikasi_dialihkan_ke_halaman_kode(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();

        $this->actingAs($owner)->get('/admin/mulai')->assertRedirect(route('verifikasi'));
    }

    public function test_cafe_belum_verifikasi_ditolak_api_sampai_owner_verifikasi(): void
    {
        Mail::fake();
        $this->registrasi();
        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $slug = $owner->cafe->slug;

        $this->getJson("/api/v1/cafes/{$slug}/staff")->assertNotFound();

        $this->actingAs($owner)->post('/verifikasi', ['code' => $this->kodeTerkirim(EmailCodeService::VERIFY)]);

        $this->getJson("/api/v1/cafes/{$slug}/staff")->assertOk();
    }

    public function test_hanya_owner_pendaftar_mandiri_yang_wajib_verifikasi(): void
    {
        Role::findOrCreate('manager', 'web');
        $cafe = Cafe::create(['name' => 'X', 'slug' => 'x-abcd', 'registered_via' => 'self']);

        $manager = User::factory()->create(['cafe_id' => $cafe->id, 'email_verified_at' => null]);
        $manager->assignRole('manager');

        $this->assertTrue($manager->hasVerifiedEmail());
    }

    public function test_lupa_password_dengan_kode(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'lupa@example.com', 'password' => 'passwordlama']);

        $this->post('/lupa-password', ['email' => 'lupa@example.com'])->assertRedirect(route('reset-password'));
        $kode = $this->kodeTerkirim(EmailCodeService::RESET);

        $this->post('/reset-password', [
            'email' => 'lupa@example.com',
            'code' => $kode,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('reset-password.selesai'));

        $this->assertTrue(Hash::check('passwordbaru1', $user->fresh()->password));

        // Kode sekali pakai
        $this->post('/reset-password', [
            'email' => 'lupa@example.com',
            'code' => $kode,
            'password' => 'passwordlain99',
            'password_confirmation' => 'passwordlain99',
        ])->assertSessionHasErrors('code');
    }

    public function test_lupa_password_email_tidak_dikenal_tidak_mengirim_dan_tidak_bocor(): void
    {
        Mail::fake();

        $this->post('/lupa-password', ['email' => 'tidakada@example.com'])
            ->assertRedirect(route('reset-password'))
            ->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_reset_dengan_kode_salah_tidak_mengganti_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'lupa2@example.com', 'password' => 'passwordlama']);
        $this->post('/lupa-password', ['email' => 'lupa2@example.com']);

        $this->post('/reset-password', [
            'email' => 'lupa2@example.com',
            'code' => '123456' === $this->kodeTerkirim(EmailCodeService::RESET) ? '654321' : '123456',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_saklar_mati_pendaftaran_tanpa_kode_dan_tanpa_email(): void
    {
        config(['jaya.email_codes' => false]);
        Mail::fake();

        $this->registrasi();

        $owner = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue($owner->hasVerifiedEmail());
        Mail::assertNothingSent();

        $this->actingAs($owner)->get('/verifikasi')->assertRedirect('/admin/mulai');
        $this->getJson("/api/v1/cafes/{$owner->cafe->slug}/staff")->assertOk();
    }

    public function test_saklar_mati_halaman_lupa_password_tidak_ada(): void
    {
        config(['jaya.email_codes' => false]);

        $this->get('/lupa-password')->assertNotFound();
        $this->get('/reset-password')->assertNotFound();
    }
}
