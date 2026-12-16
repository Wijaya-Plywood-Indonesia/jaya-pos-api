<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AppRelease;
use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    /** Info versi aplikasi kasir. Publik, dipakai app untuk menampilkan pop up pembaruan. */
    public function show(): JsonResponse
    {
        return response()->json([
            'latest' => AppRelease::latest(),
            'min' => AppRelease::min(),
            'url' => AppRelease::url(),
            'notes' => AppRelease::notes(),
        ]);
    }
}
