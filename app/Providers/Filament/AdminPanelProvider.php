<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Products\ProductResource;
use App\Http\Middleware\EnsureEmailVerified;
use App\Http\Middleware\RequireSuperAdminMfa;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Halaman Profil: tempat mengaktifkan autentikasi dua langkah
            ->profile()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])
            ->brandName('Mawra POS')
            ->favicon(asset('images/brand/favicon.png'))
            ->darkMode(false)
            // Logo bulat + nama cafe, warna logo mengikuti "Warna tema" cafe
            ->brandLogo(fn () => view('filament.brand', [
                'name' => auth()->user()?->cafe?->name,
                'color' => $this->safeColor(auth()->user()?->cafe?->theme_color),
            ]))
            ->brandLogoHeight('2.25rem')
            ->colors([
                'primary' => '#d7263d',
            ])
            ->maxContentWidth('full')
            // Seperti mockup: langsung masuk ke Kelola Menu, tanpa dashboard
            ->homeUrl(fn () => auth()->user()?->cafe_id === null
                ? \App\Filament\Pages\Ringkasan::getUrl()
                : ProductResource::getUrl('index'))
            ->navigationGroups([
                'Katalog',
                'Pengelolaan',
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new HtmlString(
                    '<link rel="stylesheet" href="' . asset('css/jaya-admin.css')
                    . '?v=' . @filemtime(public_path('css/jaya-admin.css')) . '">'
                )
            )
            // Pengumuman dari super admin: banner di atas halaman, hanya untuk user cafe dan hanya bila ada
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                function () {
                    if (auth()->user()?->cafe_id === null) {
                        return '';
                    }

                    try {
                        $items = \App\Models\Announcement::currentlyActive();
                    } catch (\Throwable $e) {
                        return ''; // tabel belum ada (belum migrate): jangan ganggu panel
                    }

                    return $items->isEmpty()
                        ? ''
                        : new HtmlString(view('filament.announcements', ['items' => $items])->render());
                }
            )
            // Tautan pendaftaran di bawah formulir masuk
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => new HtmlString(
                    (config('jaya.email_codes')
                        ? '<p style="text-align:center;margin-top:14px;font-size:14px"><a href="' . e(url('/lupa-password')) . '" style="color:#d7263d;font-weight:700">Lupa password?</a></p>'
                        : '')
                    . '<p style="text-align:center;margin-top:10px;font-size:14px">Belum punya akun? '
                    . '<a href="' . e(url('/daftar')) . '" style="color:#d7263d;font-weight:700">Daftar gratis</a></p>'
                )
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                // Owner yang daftar sendiri harus memasukkan kode verifikasi dulu
                EnsureEmailVerified::class,
                // Super admin wajib mengaktifkan autentikasi dua langkah
                RequireSuperAdminMfa::class,
            ]);
    }

    private function safeColor(?string $color): string
    {
        return $color && preg_match('/^#[0-9a-fA-F]{3,8}$/', $color) ? $color : '#d7263d';
    }
}
