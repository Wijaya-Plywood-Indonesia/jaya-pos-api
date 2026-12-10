<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NILAI = 'purchase_cancel';

    public function up(): void
    {
        // 1. Tambahkan nilai 'purchase_cancel' ke kolom ENUM type (jika kolom bertipe ENUM)
        $this->ubahEnum(fn(array $v) => array_values(array_unique([...$v, self::NILAI])));

        // 2. Tambahkan kolom JSON 'revisions' untuk menyimpan jejak koreksi kuantitas & harga
        if (! Schema::hasColumn('stock_movements', 'revisions')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->json('revisions')->nullable()->after('note');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stock_movements', 'revisions')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropColumn('revisions');
            });
        }

        if (DB::table('stock_movements')->where('type', self::NILAI)->exists()) {
            throw new RuntimeException('Masih ada catatan Batal beli di stock_movements. Hapus atau ubah dulu sebelum rollback.');
        }

        $this->ubahEnum(fn(array $v) => array_values(array_diff($v, [self::NILAI])));
    }

    private function ubahEnum(callable $ubah): void
    {
        $kolom = DB::selectOne("SHOW COLUMNS FROM `stock_movements` WHERE Field = 'type'");

        if (! $kolom || ! preg_match('/^enum\((.*)\)$/i', $kolom->Type, $m)) {
            return;
        }

        preg_match_all("/'((?:[^']|'')*)'/", $m[1], $cocok);
        $nilai = array_map(fn($v) => str_replace("''", "'", $v), $cocok[1]);

        $pdo = DB::getPdo();
        $daftar = implode(',', array_map(fn($v) => $pdo->quote($v), $ubah($nilai)));
        $null = $kolom->Null === 'YES' ? 'NULL' : 'NOT NULL';
        $default = $kolom->Default !== null
            ? 'DEFAULT ' . $pdo->quote($kolom->Default)
            : ($kolom->Null === 'YES' ? 'DEFAULT NULL' : '');

        DB::statement("ALTER TABLE `stock_movements` MODIFY `type` ENUM({$daftar}) {$null} {$default}");
    }
};
