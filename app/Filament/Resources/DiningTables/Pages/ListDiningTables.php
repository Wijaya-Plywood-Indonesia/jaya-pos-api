<?php

namespace App\Filament\Resources\DiningTables\Pages;

use App\Filament\Resources\DiningTables\DiningTableResource;
use App\Models\Cafe;
use App\Models\DiningTable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListDiningTables extends ListRecords
{
    protected static string $resource = DiningTableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Satu tombol untuk semua: tambah satu meja atau banyak meja sekaligus
            Action::make('tambah')
                ->label('Tambah meja')
                ->icon('heroicon-o-plus')
                ->modalHeading('Tambah meja')
                ->modalDescription('Isi jumlah 1 untuk satu meja, atau lebih untuk banyak meja sekaligus. Nomor dilanjutkan dari nomor terakhir. Meja yang namanya sudah ada dilewati.')
                ->modalSubmitActionLabel('Tambah')
                ->schema([
                    // Hanya tampil untuk super admin, karena user cafe otomatis terisi
                    Select::make('cafe_id')
                        ->label('Cafe')
                        ->options(fn () => Cafe::query()->pluck('name', 'id'))
                        ->required()
                        ->visible(fn () => ! auth()->user()?->cafe_id),
                    Toggle::make('numbered')
                        ->label('Beri nomor otomatis')
                        ->helperText('Matikan bila ingin satu meja dengan nama bebas, misalnya "VIP" atau "Teras".')
                        ->default(true)
                        ->live(),
                    TextInput::make('prefix')
                        ->label(fn ($get) => $get('numbered') ? 'Awalan nama' : 'Nama meja')
                        ->default('Meja')
                        ->required()
                        ->maxLength(50),
                    TextInput::make('count')
                        ->label('Jumlah meja')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->maxValue(100)
                        ->required()
                        ->visible(fn ($get) => (bool) $get('numbered')),
                    TextInput::make('from')
                        ->label('Mulai dari nomor')
                        ->numeric()
                        ->minValue(1)
                        ->placeholder('Otomatis (lanjut dari nomor terakhir)')
                        ->visible(fn ($get) => (bool) $get('numbered')),
                    TextInput::make('capacity')
                        ->label('Kapasitas (orang)')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Boleh dikosongkan.'),
                ])
                ->action(function (array $data): void {
                    $cafeId = auth()->user()?->cafe_id ?: ($data['cafe_id'] ?? null);

                    if (! $cafeId) {
                        return;
                    }

                    $prefix = trim($data['prefix']);
                    $capacity = filled($data['capacity'] ?? null) ? (int) $data['capacity'] : null;

                    // Nama bebas: satu meja saja
                    if (empty($data['numbered'])) {
                        $names = [$prefix];
                    } else {
                        $count = max(1, min(100, (int) ($data['count'] ?? 1)));

                        if (filled($data['from'] ?? null)) {
                            $from = (int) $data['from'];
                        } else {
                            // Lanjut dari nomor terbesar yang sudah ada dengan awalan yang sama
                            $max = DiningTable::withoutGlobalScopes()
                                ->where('cafe_id', $cafeId)
                                ->pluck('name')
                                ->map(fn ($n) => preg_match('/^' . preg_quote($prefix, '/') . '\s+(\d+)$/iu', $n, $m) ? (int) $m[1] : 0)
                                ->max();
                            $from = ((int) $max) + 1;
                        }

                        $names = [];
                        for ($n = $from; $n < $from + $count; $n++) {
                            $names[] = $prefix . ' ' . $n;
                        }
                    }

                    $made = 0;

                    foreach ($names as $name) {
                        $row = DiningTable::withoutGlobalScopes()->firstOrCreate(
                            ['cafe_id' => $cafeId, 'name' => $name],
                            ['capacity' => $capacity],
                        );

                        if ($row->wasRecentlyCreated) {
                            $made++;
                        }
                    }

                    $skipped = count($names) - $made;

                    Notification::make()
                        ->title($made . ' meja ditambahkan')
                        ->body($skipped > 0 ? $skipped . ' dilewati karena namanya sudah ada.' : null)
                        ->success()
                        ->send();
                }),
        ];
    }
}
