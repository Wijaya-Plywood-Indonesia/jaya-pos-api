<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan kapan owner menyetujui syarat dan kebijakan privasi (diisi saat daftar mandiri)
        Schema::table('cafes', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('terms_version', 20)->nullable();
        });

        // Daftar permintaan hak data (hapus, salinan, perbaikan). Tetap ada setelah cafenya dihapus,
        // jadi nama dan kode cafe disalin sebagai teks.
        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cafe_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cafe_name')->nullable();
            $table->string('cafe_slug')->nullable();
            $table->string('type', 20)->default('hapus'); // hapus | salinan | perbaikan | lainnya
            $table->string('requester', 160);
            $table->string('status', 20)->default('baru'); // baru | diverifikasi | selesai | ditolak
            $table->date('received_at');
            $table->date('due_at');
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_requests');

        Schema::table('cafes', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'terms_version']);
        });
    }
};
