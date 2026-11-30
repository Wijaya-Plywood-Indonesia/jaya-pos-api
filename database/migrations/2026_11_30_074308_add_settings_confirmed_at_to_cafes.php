<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafes', function (Blueprint $table) {
            // Diisi saat owner menekan Simpan di Pengaturan Cafe (menggantikan tebakan dari updated_at)
            $table->timestamp('settings_confirmed_at')->nullable()->after('registered_via');
        });

        // Cafe lama: ikuti aturan tebakan sebelumnya supaya kemajuan checklist tidak mundur
        DB::table('cafes')->get(['id', 'created_at', 'updated_at'])->each(function ($cafe) {
            if (! $cafe->created_at || ! $cafe->updated_at) {
                return;
            }

            $created = Carbon::parse($cafe->created_at);
            $updated = Carbon::parse($cafe->updated_at);

            if ($updated->gt($created->copy()->addMinutes(2))) {
                DB::table('cafes')->where('id', $cafe->id)->update(['settings_confirmed_at' => $updated]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('cafes', function (Blueprint $table) {
            $table->dropColumn('settings_confirmed_at');
        });
    }
};