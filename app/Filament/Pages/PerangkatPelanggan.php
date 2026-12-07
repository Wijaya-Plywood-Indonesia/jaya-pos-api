<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use UnitEnum;

// Super admin: tablet pelanggan yang sedang masuk, lengkap dengan versi aplikasinya.
class PerangkatPelanggan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-tablet';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Perangkat';

    protected static ?string $title = 'Perangkat Pelanggan';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'perangkat-pelanggan';

    protected string $view = 'filament.pages.perangkat-pelanggan';

    // 'semua' | 'lama' (versi di bawah terbaru) | 'belum' (belum melaporkan versi)
    public string $tampil = 'semua';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id === null;
    }

    public function getSubheading(): ?string
    {
        return 'Tablet yang sedang masuk di semua cafe, dan versi aplikasi yang dipakainya.';
    }

    public function latest(): string
    {
        return (string) config('jaya.app_version');
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    public function devices()
    {
        $latest = $this->latest();

        $rows = DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->join('cafes as c', 'c.id', '=', 'u.cafe_id')
            ->where('t.tokenable_type', User::class)
            ->orderByDesc('t.last_used_at')
            ->limit(300)
            ->get([
                'c.name as cafe', 'u.name as user_name', 't.name as device',
                't.app_version', 't.last_used_at', 't.created_at',
            ]);

        return $rows
            ->map(function ($r) use ($latest) {
                $r->status = match (true) {
                    $r->app_version === null => 'belum',
                    $latest !== '' && version_compare($r->app_version, $latest, '<') => 'lama',
                    default => 'baru',
                };

                return $r;
            })
            ->when($this->tampil === 'lama', fn ($c) => $c->where('status', 'lama'))
            ->when($this->tampil === 'belum', fn ($c) => $c->where('status', 'belum'))
            ->values();
    }

    /** Jumlah tablet per versi, untuk ringkasan di atas tabel. */
    public function perVersi(): array
    {
        return DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->where('t.tokenable_type', User::class)
            ->whereNotNull('u.cafe_id')
            ->selectRaw('coalesce(t.app_version, "belum") as versi, count(*) as jumlah')
            ->groupBy('versi')
            ->orderByDesc('versi')
            ->pluck('jumlah', 'versi')
            ->all();
    }
}
