<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super admin wajib mengaktifkan autentikasi dua langkah. Selama belum, semua halaman panel
 * dialihkan ke Profil (tempat mengaturnya). Keluar akun dan permintaan Livewire tetap boleh.
 */
class RequireSuperAdminMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! config('jaya.superadmin_mfa_required')
            || ! $user instanceof User
            || ! $user->isSuperAdmin()
            || filled($user->app_authentication_secret)
        ) {
            return $next($request);
        }

        $profileUrl = Filament::getProfileUrl();
        $profilePath = $profileUrl ? parse_url($profileUrl, PHP_URL_PATH) : null;

        $allowed = $request->is('livewire*')
            || $request->routeIs('filament.*.auth.logout')
            || ($profilePath !== null && '/' . ltrim($request->path(), '/') === $profilePath);

        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson() || $profileUrl === null) {
            abort(403, 'Aktifkan autentikasi dua langkah terlebih dahulu.');
        }

        Notification::make()
            ->title('Aktifkan autentikasi dua langkah')
            ->body('Akun super admin wajib memakai aplikasi authenticator. Aktifkan di halaman ini, lalu simpan kode pemulihannya.')
            ->warning()
            ->persistent()
            ->send();

        return redirect()->to($profileUrl);
    }
}
