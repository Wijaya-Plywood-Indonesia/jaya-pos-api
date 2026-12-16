<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\AppRelease;
use BackedEnum;
use Filament\Notifications\Notification;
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

    // Token yang sedang diberi nama panggilan, dan isi kolomnya
    public ?int $renameId = null;

    public string $renameValue = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id === null;
    }

    public function getSubheading(): ?string
    {
        return 'Tablet yang sedang masuk di semua cafe, versi aplikasinya, dan tombol untuk mengeluarkannya.';
    }

    public function latest(): string
    {
        return AppRelease::latest();
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    public function devices()
    {
        $latest = $this->latest();

        $rows = DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->join('cafes as c', 'c.id', '=', 'u.cafe_id')
            ->where('t.tokenable_type', User::class)
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
            ->orderByDesc('t.last_used_at')
            ->orderByDesc('t.created_at')
            ->limit(500)
            ->get([
                't.id', 'c.name as cafe', 'u.name as user_name', 't.name as device', 't.label',
                't.app_version', 't.last_used_at', 't.created_at', 't.tokenable_id',
            ])
            // Satu baris per akun + perangkat: sesi lama dari HP yang sama tidak ditampilkan lagi
            ->unique(fn ($r) => $r->tokenable_id . '|' . $r->device);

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

    public function startRename(int $tokenId): void
    {
        abort_unless(static::canAccess(), 403);

        $token = $this->tabletToken($tokenId);

        if (! $token) {
            return;
        }

        $this->renameId = $tokenId;
        $this->renameValue = (string) ($token->label ?? '');
    }

    public function cancelRename(): void
    {
        $this->renameId = null;
        $this->renameValue = '';
    }

    public function saveRename(): void
    {
        abort_unless(static::canAccess(), 403);

        $token = $this->renameId ? $this->tabletToken($this->renameId) : null;

        if (! $token) {
            $this->cancelRename();

            return;
        }

        $label = mb_substr(trim($this->renameValue), 0, 60);

        // Satu baris = satu perangkat, jadi semua sesi akun + nama bawaan yang sama ikut diberi nama
        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $token->tokenable_id)
            ->where('name', $token->name)
            ->update(['label' => $label === '' ? null : $label]);

        $this->cancelRename();

        Notification::make()->title('Nama perangkat disimpan')->success()->send();
    }

    /** Keluarkan tablet: semua sesi akun itu dengan nama perangkat yang sama dihapus. */
    public function revoke(int $tokenId): void
    {
        abort_unless(static::canAccess(), 403);

        $token = $this->tabletToken($tokenId);

        if (! $token) {
            return;
        }

        $deleted = DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $token->tokenable_id)
            ->where('name', $token->name)
            ->delete();

        if ($deleted) {
            ActivityLogger::record('cafe', 'Perangkat dikeluarkan oleh super admin', null, [
                'nama' => $token->cafe . ' · ' . ($token->label ?: $token->name),
                'email' => $token->user_email,
            ]);

            Notification::make()
                ->title('Perangkat dikeluarkan')
                ->body('Tablet itu akan diminta masuk lagi dengan PIN.')
                ->success()
                ->send();
        }
    }

    /** Token tablet pelanggan (bukan milik super admin). */
    private function tabletToken(int $tokenId): ?object
    {
        return DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->join('cafes as c', 'c.id', '=', 'u.cafe_id')
            ->where('t.id', $tokenId)
            ->where('t.tokenable_type', User::class)
            ->first(['t.id', 't.tokenable_id', 't.name', 't.label', 'c.name as cafe', 'u.email as user_email']);
    }

    /** Jumlah tablet per versi, untuk ringkasan di atas tabel. */
    public function perVersi(): array
    {
        return DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->where('t.tokenable_type', User::class)
            ->whereNotNull('u.cafe_id')
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
            ->get(['t.tokenable_id', 't.name', 't.app_version', 't.last_used_at', 't.created_at'])
            ->sortByDesc(fn ($r) => $r->last_used_at ?? $r->created_at)
            ->unique(fn ($r) => $r->tokenable_id . '|' . $r->name)
            ->groupBy(fn ($r) => $r->app_version ?? 'belum')
            ->map->count()
            ->sortKeysDesc()
            ->all();
    }
}
