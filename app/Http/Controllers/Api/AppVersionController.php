<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    /** Info versi aplikasi kasir. Publik, dipakai app untuk menampilkan pop up pembaruan. */
    public function show(): JsonResponse
    {
        return response()->json([
            'latest' => (string) config('jaya.app_version'),
            'min' => (string) (config('jaya.app_min_version') ?: '0.0.0'),
            'url' => config('jaya.app_download_url'),
            'notes' => config('jaya.app_update_notes'),
        ]);
    }
}