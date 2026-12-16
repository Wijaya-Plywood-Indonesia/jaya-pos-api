<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use UnitEnum;

// Super admin: catatan kejadian penting (login, login gagal, cafe baru, cafe diaktifkan/dinonaktifkan).
class LogAktivitas extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?string $title = 'Log Aktivitas';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'log-aktivitas';

    protected string $view = 'filament.pages.log-aktivitas';

    // 'semua' | 'login' | 'login-gagal' | 'cafe'
    public string $tampil = 'semua';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id === null;
    }

    public function getSubheading(): ?string
    {
        return 'Kejadian penting di panel web. Password tidak pernah dicatat.';
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    public function entries()
    {
        return DB::table('activity_log as a')
            ->leftJoin('users as u', function ($j) {
                $j->on('u.id', '=', 'a.causer_id')->where('a.causer_type', '=', User::class);
            })
            ->leftJoin('cafes as c', 'c.id', '=', 'u.cafe_id')
            ->whereIn('a.log_name', ['login', 'login-gagal', 'cafe', 'aplikasi'])
            ->when($this->tampil !== 'semua', fn ($q) => $q->where('a.log_name', $this->tampil))
            ->orderByDesc('a.id')
            ->limit(200)
            ->get(['a.id', 'a.log_name', 'a.description', 'a.properties', 'a.created_at',
                'u.name as pelaku', 'u.email as pelaku_email', 'c.name as cafe'])
            ->map(function ($r) {
                $p = json_decode((string) $r->properties, true) ?: [];
                $r->detail = collect([
                    $r->pelaku ? $r->pelaku . ($r->cafe ? ' (' . $r->cafe . ')' : ' (super admin)') : null,
                    $p['nama'] ?? null,
                    $p['cara'] ?? null,
                    $p['email'] ?? null,
                    isset($p['dari'], $p['ke']) ? $p['dari'] . ' → ' . $p['ke'] : null,
                    isset($p['ip']) ? 'IP ' . $p['ip'] : null,
                ])->filter()->implode(' · ');

                return $r;
            });
    }
}
