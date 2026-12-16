<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\AppRelease;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use UnitEnum;

// Super admin: atur versi terbaru dan versi minimum aplikasi kasir tanpa mengedit .env di server.
class VersiAplikasi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Versi Aplikasi';

    protected static ?string $title = 'Versi Aplikasi Kasir';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'versi-aplikasi';

    protected string $view = 'filament.pages.versi-aplikasi';

    public ?array $data = [];

    private const SEMVER = '/^\d+\.\d+\.\d+$/';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'Mengatur pop up "Perlu pembaruan" di aplikasi kasir. Berlaku langsung, tanpa edit server.';
    }

    public function mount(): void
    {
        $this->form->fill([
            'app_version' => AppRelease::get('app_version'),
            'app_min_version' => AppRelease::get('app_min_version'),
            'app_download_url' => AppRelease::get('app_download_url'),
            'app_update_notes' => AppRelease::get('app_update_notes'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('app_version')
                            ->label('Versi terbaru')
                            ->placeholder('1.2.0')
                            ->helperText('Sama dengan version: di pubspec.yaml, tanpa +angka. Kosong = tanpa pop up.')
                            ->regex(self::SEMVER)
                            ->validationMessages(['regex' => 'Gunakan format angka.angka.angka, contoh 1.2.0.'])
                            ->maxLength(20),
                        TextInput::make('app_min_version')
                            ->label('Versi minimum (wajib update)')
                            ->placeholder('1.0.0')
                            ->helperText('Aplikasi di bawah versi ini dipaksa update dan tidak bisa dipakai.')
                            ->regex(self::SEMVER)
                            ->validationMessages(['regex' => 'Gunakan format angka.angka.angka, contoh 1.0.0.'])
                            ->maxLength(20),
                        TextInput::make('app_download_url')
                            ->label('Alamat unduh')
                            ->url()
                            ->placeholder('https://play.google.com/store/apps/details?id=...')
                            ->helperText('Play Store atau link APK. Juga dipakai tombol unduh di halaman depan.')
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Textarea::make('app_update_notes')
                            ->label('Catatan pembaruan')
                            ->rows(3)
                            ->maxLength(500)
                            ->helperText('Tampil di pop up. Tulis singkat apa yang baru atau diperbaiki.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $latest = trim((string) ($state['app_version'] ?? ''));
        $min = trim((string) ($state['app_min_version'] ?? ''));

        if ($latest !== '' && $min !== '' && version_compare($min, $latest, '>')) {
            Notification::make()
                ->title('Versi minimum lebih tinggi dari versi terbaru')
                ->body('Semua aplikasi akan terkunci. Naikkan versi terbaru dulu, atau turunkan versi minimum.')
                ->danger()
                ->send();

            return;
        }

        $before = [
            'terbaru' => AppRelease::latest(),
            'minimum' => AppRelease::min(),
        ];

        AppRelease::save($state);

        $after = [
            'terbaru' => AppRelease::latest(),
            'minimum' => AppRelease::min(),
        ];

        if ($before !== $after) {
            ActivityLogger::record('aplikasi', 'Versi aplikasi kasir diubah', null, [
                'dari' => "terbaru {$before['terbaru']}, minimum {$before['minimum']}",
                'ke' => "terbaru {$after['terbaru']}, minimum {$after['minimum']}",
            ]);
        }

        Notification::make()->title('Versi aplikasi disimpan')->success()->send();
    }

    /** Jumlah tablet yang akan terkunci bila versi minimum diterapkan seperti isi form saat ini. */
    public function terkunci(): int
    {
        $min = trim((string) ($this->data['app_min_version'] ?? ''));

        if ($min === '' || ! preg_match(self::SEMVER, $min)) {
            return 0;
        }

        return $this->tabletAktif()
            ->filter(fn ($r) => $r->app_version !== null && version_compare($r->app_version, $min, '<'))
            ->count();
    }

    /** Tablet dengan versi belum tercatat (tidak ikut dihitung terkunci). */
    public function belumTercatat(): int
    {
        return $this->tabletAktif()->whereNull('app_version')->count();
    }

    public function totalTablet(): int
    {
        return $this->tabletAktif()->count();
    }

    /** @return \Illuminate\Support\Collection<int, object> satu baris per akun + perangkat */
    private function tabletAktif()
    {
        return DB::table('personal_access_tokens as t')
            ->join('users as u', 'u.id', '=', 't.tokenable_id')
            ->where('t.tokenable_type', User::class)
            ->whereNotNull('u.cafe_id')
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
            ->get(['t.tokenable_id', 't.name', 't.app_version', 't.last_used_at', 't.created_at'])
            ->sortByDesc(fn ($r) => $r->last_used_at ?? $r->created_at)
            ->unique(fn ($r) => $r->tokenable_id . '|' . $r->name)
            ->values();
    }
}
