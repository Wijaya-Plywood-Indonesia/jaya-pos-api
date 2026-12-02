<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Owner yang mendaftar sendiri dan belum memasukkan kode verifikasi diarahkan ke halaman kode.
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasVerifiedEmail() && ! $request->routeIs('filament.*.auth.logout')) {
            return redirect()->route('verifikasi');
        }

        return $next($request);
    }
}
