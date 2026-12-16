<?php

namespace App\Services;

use App\Models\Cafe;
use App\Models\DataRequest;
use App\Models\Product;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Menghapus satu cafe beserta seluruh datanya secara permanen (permintaan penghapusan data pelanggan).
 *
 * Yang dihapus: transaksi, menu, stok, outlet, kode aktivasi, catatan internal (lewat cascade database),
 * semua akun pengguna cafe beserta token tablet, peran, sesi, kode email, foto produk di storage,
 * dan catatan aktivitas yang berisi akun-akun itu.
 * Yang dipertahankan: satu catatan "Cafe dihapus permanen" (tanpa data pribadi) sebagai bukti penghapusan,
 * dan salinan di backup hosting sampai masa retensinya habis.
 */
class CafeEraser
{
    /** @return array{pengguna:int, transaksi:int, foto:int, foto_gagal:int} */
    public function erase(Cafe $cafe): array
    {
        $cafeId = $cafe->id;
        $nama = $cafe->name;
        $slug = $cafe->slug;

        $users = User::where('cafe_id', $cafeId)->get(['id', 'email']);
        $userIds = $users->pluck('id')->all();
        $emails = $users->pluck('email')->filter()->map(fn ($e) => strtolower($e))->all();

        // Pengaman: akun super admin tidak pernah ikut terhapus
        if (User::whereIn('id', $userIds)->get()->contains(fn (User $u) => $u->hasRole('super_admin'))) {
            throw new \RuntimeException('Cafe ini memiliki akun super admin, penghapusan dibatalkan.');
        }

        $transaksi = DB::table('orders')->where('cafe_id', $cafeId)->count();

        // Foto produk: baris media tidak ikut terhapus oleh cascade database, jadi dikumpulkan dulu
        $produkIds = DB::table('products')->where('cafe_id', $cafeId)->pluck('id');
        $mediaIds = Media::where('model_type', Product::class)->whereIn('model_id', $produkIds)->pluck('id')->all();

        DB::transaction(function () use ($cafe, $cafeId, $userIds, $emails) {
            if ($userIds) {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', User::class)
                    ->whereIn('tokenable_id', $userIds)
                    ->delete();
            }

            // Permintaan data yang terkait ditandai selesai sebelum cafe dihapus, karena sesudahnya cafe_id menjadi kosong
            DataRequest::where('cafe_id', $cafeId)
                ->where('type', 'hapus')
                ->whereIn('status', ['baru', 'diverifikasi'])
                ->update([
                    'status' => 'selesai',
                    'completed_at' => now(),
                    'handled_by' => auth()->id(),
                    'updated_at' => now(),
                ]);

            // Cafe dulu: cascade database menghapus pesanan, shift, stok, menu, dan lainnya.
            // Akun baru bisa dihapus sesudahnya, karena pesanan dan shift masih menunjuk ke akun itu.
            $cafe->delete();

            if ($userIds) {
                DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $userIds)->delete();
                DB::table('model_has_permissions')->where('model_type', User::class)->whereIn('model_id', $userIds)->delete();
                DB::table('sessions')->whereIn('user_id', $userIds)->delete();

                DB::table('activity_log')
                    ->where('causer_type', User::class)
                    ->whereIn('causer_id', $userIds)
                    ->delete();
            }

            if ($emails) {
                DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
                DB::table('email_codes')->whereIn('email', $emails)->delete();

                // Catatan login gagal menyimpan email yang diketik orang
                foreach ($emails as $email) {
                    DB::table('activity_log')
                        ->where('log_name', 'login-gagal')
                        ->where('properties', 'like', '%' . $email . '%')
                        ->delete();
                }
            }

            DB::table('activity_log')
                ->where('subject_type', Cafe::class)
                ->where('subject_id', $cafeId)
                ->delete();

            if ($userIds) {
                // Hanya akun milik cafe ini, tidak pernah akun super admin
                User::whereIn('id', $userIds)->delete();
            }
        });

        // Berkas dihapus setelah database berhasil, karena berkas yang sudah terhapus tidak bisa dikembalikan
        $foto = 0;
        $gagal = 0;

        foreach (Media::whereIn('id', $mediaIds)->get() as $media) {
            try {
                $media->delete();
                $foto++;
            } catch (\Throwable $e) {
                $gagal++;
                report($e);
            }
        }

        ActivityLogger::record('cafe', 'Cafe dihapus permanen', null, [
            'nama' => "{$nama} ({$slug})",
            'cara' => count($userIds) . " akun, {$transaksi} transaksi, {$foto} foto dihapus",
        ]);

        return [
            'pengguna' => count($userIds),
            'transaksi' => $transaksi,
            'foto' => $foto,
            'foto_gagal' => $gagal,
        ];
    }
}
