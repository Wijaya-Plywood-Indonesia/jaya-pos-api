<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Permintaan hak data dari pelanggan (hapus, salinan, perbaikan). */
class DataRequest extends Model
{
    protected $guarded = [];

    // Target penyelesaian di Kebijakan Privasi bagian 12: 45 hari kerja
    public const TARGET_HARI_KERJA = 45;

    public const JENIS = [
        'hapus' => 'Hapus data',
        'salinan' => 'Minta salinan data',
        'perbaikan' => 'Perbaikan data',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'baru' => 'Baru',
        'diverifikasi' => 'Diverifikasi',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'date',
            'due_at' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** Tambah hari kerja (Senin sampai Jumat). Hari libur nasional tidak dihitung. */
    public static function tambahHariKerja(Carbon $dari, int $hari): Carbon
    {
        $t = $dari->copy();

        while ($hari > 0) {
            $t->addDay();

            if (! $t->isWeekend()) {
                $hari--;
            }
        }

        return $t;
    }

    public function terbuka(): bool
    {
        return in_array($this->status, ['baru', 'diverifikasi'], true);
    }

    public function terlambat(): bool
    {
        return $this->terbuka() && $this->due_at->lt(today());
    }
}
