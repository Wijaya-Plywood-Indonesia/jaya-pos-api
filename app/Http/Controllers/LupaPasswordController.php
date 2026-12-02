<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

// Lupa password: minta kode 6 angka lewat email, lalu masukkan kode dan password baru.
class LupaPasswordController extends Controller
{
    public function __construct(private EmailCodeService $codes)
    {
        // Halaman ini hanya ada saat fitur kode email dinyalakan (JAYA_EMAIL_CODES=true)
        abort_unless(config('jaya.email_codes'), 404);
    }

    public function form(): View
    {
        return view('auth.lupa-password');
    }

    public function send(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate(
            ['email' => ['required', 'email', 'max:120']],
            ['required' => 'Email wajib diisi.', 'email' => 'Format email belum benar.', 'max' => 'Email terlalu panjang.'],
        );

        // Jawaban sama untuk email terdaftar maupun tidak, supaya daftar email tidak bisa diintip
        $wait = 0;

        if (User::where('email', $data['email'])->exists()) {
            try {
                $wait = $this->codes->issue($data['email'], EmailCodeService::RESET);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $status = $wait > 0
            ? "Kode sudah dikirim sebelumnya. Bila belum masuk, tunggu {$wait} detik lalu minta lagi."
            : 'Bila email itu terdaftar, kode 6 angka sudah dikirim. Cek kotak masuk dan folder spam.';

        return redirect()->route('reset-password')
            ->with('status', $status)
            ->withInput(['email' => $data['email']]);
    }

    public function resetForm(): View
    {
        return view('auth.reset-password');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email belum benar.',
            'digits' => 'Kode terdiri dari 6 angka.',
            'min' => ':attribute terlalu pendek (minimal :min karakter).',
            'max' => ':attribute terlalu panjang.',
            'confirmed' => 'Konfirmasi password tidak sama.',
        ], [
            'email' => 'Email',
            'code' => 'Kode',
            'password' => 'Password baru',
        ]);

        $user = User::where('email', $data['email'])->first();

        // Pesan sama untuk email tidak dikenal, kode salah, dan kode kedaluwarsa
        if (! $this->codes->check($data['email'], EmailCodeService::RESET, $data['code']) || ! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['code' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.']);
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
            // Kode sampai ke email ini, jadi kepemilikan emailnya terbukti
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return redirect()->route('reset-password.selesai');
    }
}
