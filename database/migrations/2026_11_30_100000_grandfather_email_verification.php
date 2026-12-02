<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Verifikasi email baru diwajibkan untuk pendaftar baru. Akun yang sudah ada dianggap
    // terverifikasi, supaya owner lama tidak tiba-tiba terkunci di halaman verifikasi.
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Tidak ada yang perlu dikembalikan
    }
};
