<?php

namespace App\Http\Controllers;

use App\Services\EmailCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

// Halaman kode verifikasi untuk owner yang baru mendaftar.
class VerifikasiEmailController extends Controller
{
    public function __construct(private EmailCodeService $codes)
    {
    }

    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect('/admin/login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect('/admin/mulai');
        }

        return view('auth.verifikasi', ['email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect('/admin/login');
        }

        $data = $request->validate(
            ['code' => ['required', 'digits:6']],
            ['required' => 'Masukkan kode 6 angka dari email.', 'digits' => 'Kode terdiri dari 6 angka.'],
        );

        if (! $this->codes->check($user->email, EmailCodeService::VERIFY, $data['code'])) {
            return back()->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.']);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect('/admin/mulai');
    }

    public function resend(): RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect('/admin/login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect('/admin/mulai');
        }

        try {
            $wait = $this->codes->issue($user->email, EmailCodeService::VERIFY);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => 'Email belum bisa dikirim. Coba lagi beberapa saat.']);
        }

        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        return back()->with('status', 'Kode baru sudah dikirim. Cek kotak masuk dan folder spam.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}
