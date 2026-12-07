<?php

namespace App\Filament\Pages;

use App\Models\Cafe;
use App\Models\Order;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

// Halaman awal super admin: kondisi bisnis Mawra sekali lihat. Tidak menampilkan omset cafe.
class Ringkasan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Ringkasan';

    protected static ?string $title = 'Ringkasan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'ringkasan';

    protected string $view = 'filament.pages.ringkasan';

    // Hanya super admin (user tanpa cafe)
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id === null;
    }

    public function getSubheading(): ?string
    {
        return 'Kondisi pelanggan Mawra POS saat ini.';
    }

    /** @return array<string, int> */
    public function stats(): array
    {
        $week = now()->subDays(7);

        return [
            'cafe' => Cafe::count(),
            'aktif' => Cafe::where('is_active', true)->count(),
            'nonaktif' => Cafe::where('is_active', false)->count(),
            'baru7' => Cafe::where('created_at', '>=', $week)->count(),
            'dipakai7' => Cafe::whereHas('orders', fn (Builder $o) => $o->where('ordered_at', '>=', $week))->count(),
            'belumPernah' => Cafe::whereDoesntHave('orders')->count(),
            'belumVerifikasi' => Cafe::where('registered_via', 'self')
                ->whereDoesntHave('users', fn (Builder $u) => $u->whereNotNull('email_verified_at'))
                ->count(),
            'transaksiHariIni' => Order::whereDate('ordered_at', today())->count(),
            'transaksi7' => Order::where('ordered_at', '>=', $week)->count(),
            'perangkat' => DB::table('personal_access_tokens as t')
                ->join('users as u', 'u.id', '=', 't.tokenable_id')
                ->where('t.tokenable_type', User::class)
                ->whereNotNull('u.cafe_id')
                ->count(),
        ];
    }

    /** Cafe yang mendaftar lebih dari 7 hari lalu tetapi belum pernah transaksi. */
    public function perluDihubungi()
    {
        return Cafe::with('owner')
            ->where('is_active', true)
            ->where('created_at', '<', now()->subDays(7))
            ->whereDoesntHave('orders')
            ->orderBy('created_at')
            ->limit(8)
            ->get();
    }

    public function terbaru()
    {
        return Cafe::with('owner')->latest()->limit(8)->get();
    }
}
