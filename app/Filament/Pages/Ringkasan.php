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
            // Sesi yang masih berlaku; HP yang sama dihitung sekali (akun + nama perangkat)
            'perangkat' => (int) DB::table('personal_access_tokens as t')
                ->join('users as u', 'u.id', '=', 't.tokenable_id')
                ->where('t.tokenable_type', User::class)
                ->whereNotNull('u.cafe_id')
                ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
                ->selectRaw("count(distinct concat(t.tokenable_id, '|', t.name)) as n")
                ->value('n'),
        ];
    }

    /**
     * Pertumbuhan 12 minggu terakhir: cafe baru dan cafe yang dipakai (ada transaksi) per minggu.
     * Minggu dihitung Senin sampai Minggu.
     *
     * @return array{labels: array<int,string>, baru: array<int,int>, aktif: array<int,int>, maxBaru: int, maxAktif: int, total: int}
     */
    public function pertumbuhan(): array
    {
        $minggu = [];
        $mulai = now()->startOfWeek()->subWeeks(11);

        for ($i = 0; $i < 12; $i++) {
            $d = $mulai->copy()->addWeeks($i);
            $minggu[] = ['key' => $d->isoWeekYear * 100 + $d->isoWeek, 'label' => $d->format('d/m')];
        }

        $baru = DB::table('cafes')
            ->where('created_at', '>=', $mulai)
            ->selectRaw('yearweek(created_at, 1) as w, count(*) as n')
            ->groupBy('w')->pluck('n', 'w');

        $aktif = DB::table('orders')
            ->where('ordered_at', '>=', $mulai)
            ->selectRaw('yearweek(ordered_at, 1) as w, count(distinct cafe_id) as n')
            ->groupBy('w')->pluck('n', 'w');

        $b = array_map(fn ($m) => (int) ($baru[$m['key']] ?? 0), $minggu);
        $a = array_map(fn ($m) => (int) ($aktif[$m['key']] ?? 0), $minggu);

        return [
            'labels' => array_column($minggu, 'label'),
            'baru' => $b,
            'aktif' => $a,
            'maxBaru' => max(1, ...$b),
            'maxAktif' => max(1, ...$a),
            'total' => Cafe::count(),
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
