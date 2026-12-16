<?php

namespace App\Filament\Pages;

use App\Models\Cafe;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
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

    // Filter: id cafe (kosong = semua), rentang tanggal (Y-m-d), kata kunci
    public string $cafeId = '';

    public string $dari = '';

    public string $sampai = '';

    public string $cari = '';

    // Jumlah baris yang ditampilkan; tombol "Tampilkan lebih banyak" menambah 100
    public int $batas = 100;

    private const MAKS_EKSPOR = 5000;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id === null;
    }

    public function getSubheading(): ?string
    {
        return 'Kejadian penting di panel web. Password tidak pernah dicatat.';
    }

    public function updated(string $name): void
    {
        // Ganti filter = mulai lagi dari 100 baris pertama
        if (in_array($name, ['tampil', 'cafeId', 'dari', 'sampai', 'cari'], true)) {
            $this->batas = 100;
        }
    }

    public function lagi(): void
    {
        $this->batas = min($this->batas + 100, self::MAKS_EKSPOR);
    }

    public function resetFilter(): void
    {
        $this->reset(['tampil', 'cafeId', 'dari', 'sampai', 'cari']);
        $this->batas = 100;
    }

    /** @return \Illuminate\Support\Collection<int, Cafe> */
    public function daftarCafe()
    {
        return Cafe::orderBy('name')->get(['id', 'name']);
    }

    private function query()
    {
        $zona = config('app.timezone');

        $dari = $this->tanggal($this->dari);
        $sampai = $this->tanggal($this->sampai);

        $cari = trim($this->cari);

        return DB::table('activity_log as a')
            ->leftJoin('users as u', function ($j) {
                $j->on('u.id', '=', 'a.causer_id')->where('a.causer_type', '=', User::class);
            })
            ->leftJoin('cafes as c', 'c.id', '=', 'u.cafe_id')
            ->whereIn('a.log_name', ['login', 'login-gagal', 'cafe', 'aplikasi'])
            ->when($this->tampil !== 'semua', fn ($q) => $q->where('a.log_name', $this->tampil))
            // Login gagal tidak punya pelaku, jadi tidak muncul bila filter cafe dipakai
            ->when($this->cafeId !== '', fn ($q) => $q->where('u.cafe_id', (int) $this->cafeId))
            ->when($dari, fn ($q) => $q->where('a.created_at', '>=', Carbon::parse($dari, $zona)->startOfDay()))
            ->when($sampai, fn ($q) => $q->where('a.created_at', '<=', Carbon::parse($sampai, $zona)->endOfDay()))
            ->when($cari !== '', function ($q) use ($cari) {
                $like = '%' . $cari . '%'; // nilai diikat sebagai parameter; % atau _ hanya memperluas pencarian
                $q->where(fn ($w) => $w
                    ->where('a.description', 'like', $like)
                    ->orWhere('a.properties', 'like', $like)
                    ->orWhere('u.name', 'like', $like)
                    ->orWhere('u.email', 'like', $like));
            })
            ->orderByDesc('a.id');
    }

    private function tanggal(string $v): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    private function select(): array
    {
        return ['a.id', 'a.log_name', 'a.description', 'a.properties', 'a.created_at',
            'u.name as pelaku', 'u.email as pelaku_email', 'c.name as cafe'];
    }

    private function susun(object $r): object
    {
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
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    public function entries()
    {
        return $this->query()
            ->limit($this->batas + 1)
            ->get($this->select())
            ->map(fn ($r) => $this->susun($r));
    }

    /** Ekspor CSV sesuai filter saat ini (paling banyak 5.000 baris, terbaru dulu). */
    public function ekspor()
    {
        abort_unless(static::canAccess(), 403);

        $rows = $this->query()->limit(self::MAKS_EKSPOR)->get($this->select())
            ->map(fn ($r) => $this->susun($r));

        $nama = 'log-aktivitas-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Waktu', 'Jenis', 'Kejadian', 'Keterangan']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    Carbon::parse($r->created_at)->format('Y-m-d H:i:s'),
                    $r->log_name,
                    $this->amanCsv($r->description),
                    $this->amanCsv($r->detail),
                ]);
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Sel yang diawali = + - @ dianggap rumus oleh Excel; beri tanda petik di depannya. */
    private function amanCsv(?string $v): string
    {
        $v = (string) $v;

        return ($v !== '' && str_contains("=+-@\t\r", $v[0])) ? "'" . $v : $v;
    }
}
