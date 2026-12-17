<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_requests', function (Blueprint $table) {
            // Email pemohon untuk menghubungi dan memverifikasi identitas (dari formulir publik)
            $table->string('requester_email', 160)->nullable()->after('requester');
            // 'form' = dikirim lewat halaman /permintaan-data, 'manual' = dicatat super admin
            $table->string('source', 10)->default('manual')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('data_requests', function (Blueprint $table) {
            $table->dropColumn(['requester_email', 'source']);
        });
    }
};
