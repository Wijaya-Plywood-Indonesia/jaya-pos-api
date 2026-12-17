<?php

namespace App\Filament\Pages;

use App\Models\Cafe;
use App\Models\DataRequest;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use UnitEnum;

// Super admin: daftar permintaan hak data (hapus, salinan, perbaikan) yang masuk lewat email support,
// lengkap dengan tenggat 45 hari kerja sesuai Kebijakan Privasi.
class PermintaanData extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Permintaan Data';

    protected static ?string $title = 'Permintaan Data Pelanggan';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'permintaan-data';

    protected string $view = 'filament.pages.permintaan-data';

    public ?array $data = [];

    // 'terbuka' | 'selesai' | 'semua'
    public string $tampil = 'terbuka';

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        try {
            $n = DataRequest::where('status', 'baru')->count();
        } catch (\Throwable $e) {
            return null;
        }

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'Permintaan dari formulir /permintaan-data masuk otomatis. Email biasa ke support@mawra.id dicatat di sini secara manual supaya tenggatnya terpantau. Target penyelesaian: ' . DataRequest::TARGET_HARI_KERJA . ' hari kerja.';
    }

    public function mount(): void
    {
        $this->form->fill($this->kosong());
    }

    private function kosong(): array
    {
        return ['type' => 'hapus', 'received_at' => today()->toDateString()];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Catat permintaan baru')
                    ->columns(2)
                    ->schema([
                        TextInput::make('requester')
                            ->label('Pemohon')
                            ->placeholder('Nama dan email pengirim')
                            ->required()
                            ->maxLength(160),
                        Select::make('type')
                            ->label('Jenis permintaan')
                            ->options(DataRequest::JENIS)
                            ->required(),
                        Select::make('cafe_id')
                            ->label('Cafe terkait (bila ada)')
                            ->options(fn () => Cafe::orderBy('name')->pluck('name', 'id')->all())
                            ->searchable(),
                        DatePicker::make('received_at')
                            ->label('Tanggal diterima')
                            ->required()
                            ->maxDate(today()),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->maxLength(1000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $cafe = ! empty($state['cafe_id']) ? Cafe::find($state['cafe_id']) : null;
        $diterima = Carbon::parse($state['received_at']);

        DataRequest::create([
            'cafe_id' => $cafe?->id,
            'cafe_name' => $cafe?->name,
            'cafe_slug' => $cafe?->slug,
            'type' => $state['type'],
            'requester' => trim($state['requester']),
            'source' => 'manual',
            'status' => 'baru',
            'received_at' => $diterima->toDateString(),
            'due_at' => DataRequest::tambahHariKerja($diterima, DataRequest::TARGET_HARI_KERJA)->toDateString(),
            'notes' => $state['notes'] ?? null,
            'handled_by' => auth()->id(),
        ]);

        $this->form->fill($this->kosong());

        Notification::make()->title('Permintaan dicatat')->success()->send();
    }

    public function ubahStatus(int $id, string $status): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(array_key_exists($status, DataRequest::STATUS), 422);

        $r = DataRequest::find($id);

        if (! $r) {
            return;
        }

        $r->update([
            'status' => $status,
            'completed_at' => in_array($status, ['selesai', 'ditolak'], true) ? now() : null,
            'handled_by' => auth()->id(),
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, DataRequest> */
    public function daftar()
    {
        return DataRequest::query()
            ->when($this->tampil === 'terbuka', fn ($q) => $q->whereIn('status', ['baru', 'diverifikasi']))
            ->when($this->tampil === 'selesai', fn ($q) => $q->whereIn('status', ['selesai', 'ditolak']))
            ->orderBy('due_at')
            ->limit(200)
            ->get();
    }

    public function jumlahTerlambat(): int
    {
        return DataRequest::whereIn('status', ['baru', 'diverifikasi'])->where('due_at', '<', today())->count();
    }
}
