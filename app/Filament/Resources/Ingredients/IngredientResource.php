<?php

namespace App\Filament\Resources\Ingredients;

use App\Filament\Resources\Ingredients\Pages\ManageIngredients;
use App\Models\Ingredient;
use App\Models\Option;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IngredientResource extends Resource
{
    protected static ?string $model = Ingredient::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?string $navigationLabel = 'Daftar Bahan';

    protected static ?string $modelLabel = 'Bahan';

    protected static ?string $pluralModelLabel = 'Bahan';

    protected static ?int $navigationSort = 4;

    // Bahan milik cafe, jadi tidak ditampilkan untuk super admin
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->cafe_id !== null && $user->hasAnyRole(['owner', 'manager']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama bahan')->required()->maxLength(255),
            Select::make('unit')->label('Satuan')->required()
                ->options(function (?Ingredient $record) {
                    $opsi = ['g' => 'g', 'ml' => 'ml', 'pcs' => 'pcs', 'porsi' => 'porsi'];

                    // Satuan lama yang sudah tersimpan (misalnya lembar) tetap muncul
                    if ($record?->unit && ! isset($opsi[$record->unit])) {
                        $opsi[$record->unit] = $record->unit;
                    }

                    return $opsi;
                })
                ->live(),
            // Hanya saat tambah bahan baru, untuk bahan yang dibeli per kg atau per liter
            Toggle::make('per_besar')
                ->label(fn ($get) => $get('unit') === 'ml' ? 'Harga saya per liter (bukan per ml)' : 'Harga saya per kg (bukan per gram)')
                ->helperText('Aktifkan bila harga di bawah adalah harga per kg atau liter. Stok dan resep tetap dalam gram atau ml, harga dikonversi otomatis.')
                ->default(false)
                ->live()
                ->dehydrated(false)
                ->visible(fn ($get, string $operation) => $operation === 'create' && in_array($get('unit'), ['g', 'ml'], true)),
            TextInput::make('cost_per_unit')
                ->label(fn ($get) => $get('per_besar') ? ($get('unit') === 'ml' ? 'Harga per liter' : 'Harga per kg') : 'Harga per satuan')
                ->numeric()->minValue(0)->required()->prefix('Rp')
                ->dehydrateStateUsing(fn ($state, $get) => $get('per_besar') ? round((float) $state / 1000, 4) : $state),
            TextInput::make('min_stock')->label('Stok minimum')
                ->numeric()->minValue(0)->default(0)
                ->helperText('Di bawah angka ini, bahan ditandai Menipis di aplikasi kasir.'),
            Toggle::make('is_sweetener')->label('Bahan pemanis')
                ->helperText('Aktifkan untuk gula atau sirup. Pemakaiannya ikut berkurang atau hilang saat kasir memilih Less Sugar atau No Sugar.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Bahan')->searchable()->sortable()->weight('bold'),
                TextColumn::make('unit')->label('Satuan'),
                TextColumn::make('cost_per_unit')->label('Harga rata-rata/satuan')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
                TextColumn::make('current_stock')->label('Stok')->numeric(decimalPlaces: 1),
                TextColumn::make('min_stock')->label('Minimum')->numeric(decimalPlaces: 1),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Ingredient $record) => $record->current_stock <= 0
                        ? 'Habis'
                        : ($record->current_stock <= $record->min_stock ? 'Menipis' : 'Aman'))
                    ->color(fn (string $state) => match ($state) {
                        'Habis' => 'danger',
                        'Menipis' => 'warning',
                        default => 'success',
                    }),
            ])
            ->defaultSort('name')
            ->recordActions([
                // Riwayat stok masuk, keluar, dan perubahan harga rata-rata
                Action::make('riwayat')
                    ->label('Riwayat')
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->modalHeading(fn (Ingredient $record) => 'Riwayat ' . $record->name)
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function (Ingredient $record) {
                        $rows = StockMovement::where('ingredient_id', $record->id)
                            ->latest('id')->limit(60)->get();
                        $users = User::whereIn('id', $rows->pluck('created_by')->filter()->unique())->pluck('name', 'id');

                        return view('filament.ingredient-history', [
                            'ingredient' => $record,
                            'rows' => $rows,
                            'users' => $users,
                        ]);
                    }),
                // Menambah stok dan mencatatnya sebagai pembelian (biaya)
                Action::make('restock')
                    ->label('Beli stok')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->modalHeading(fn (Ingredient $record) => 'Beli stok ' . $record->name)
                    ->modalDescription(fn (Ingredient $record) => 'Stok sekarang ' . rtrim(rtrim(number_format((float) $record->current_stock, 3, ',', '.'), '0'), ',') . ' ' . $record->unit
                        . ', harga rata-rata Rp ' . number_format((float) $record->cost_per_unit, 0, ',', '.') . '/' . $record->unit . '.')
                    ->schema(fn (Ingredient $record) => [
                        TextInput::make('quantity')
                            ->label('Jumlah dibeli')
                            ->numeric()
                            ->required()
                            ->minValue(0.001)
                            ->suffix($record->unit),
                        TextInput::make('total_price')
                            ->label('Total harga beli')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->placeholder('Contoh: 22000')
                            ->helperText('Isi sesuai uang yang dibayar. Harga per satuan bahan akan dirata-rata dengan stok yang masih ada, jadi HPP menu tetap wajar walau harga beli berubah. Kosongkan bila harganya tidak berubah.'),
                        TextInput::make('note')->label('Catatan')->maxLength(200),
                    ])
                    ->action(function (Ingredient $record, array $data) {
                        app(StockService::class)->restock(
                            $record,
                            (float) $data['quantity'],
                            auth()->id(),
                            auth()->user()?->outlet_id,
                            $data['note'] ?? null,
                            filled($data['total_price'] ?? null) ? (float) $data['total_price'] : null,
                        );

                        Notification::make()->title('Stok ' . $record->name . ' bertambah')->success()->send();
                    }),
                // Menyamakan stok sistem dengan hasil hitung di rak (stok opname)
                Action::make('opname')
                    ->label('Koreksi stok')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalHeading(fn (Ingredient $record) => 'Koreksi stok ' . $record->name)
                    ->schema(fn (Ingredient $record) => [
                        TextInput::make('actual')
                            ->label('Stok sebenarnya (hasil hitung)')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default($record->current_stock)
                            ->suffix($record->unit),
                        TextInput::make('note')
                            ->label('Alasan')
                            ->placeholder('Contoh: stok opname akhir bulan')
                            ->maxLength(200),
                    ])
                    ->action(function (Ingredient $record, array $data) {
                        app(StockService::class)->adjustTo(
                            $record,
                            (float) $data['actual'],
                            auth()->id(),
                            $data['note'] ?? null,
                        );

                        Notification::make()->title('Stok ' . $record->name . ' dikoreksi')->success()->send();
                    }),
                EditAction::make(),
                // Bahan yang masih dipakai di resep atau pilihan menu tidak boleh dihapus
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Ingredient $record) {
                        $dipakai = static::pemakaian($record);

                        if ($dipakai === []) {
                            return;
                        }

                        $daftar = collect($dipakai)->take(6)->implode(', ');
                        $lebih = count($dipakai) > 6 ? ' dan ' . (count($dipakai) - 6) . ' lainnya' : '';

                        Notification::make()
                            ->title($record->name . ' masih dipakai')
                            ->body('Dipakai di: ' . $daftar . $lebih . '. Hapus dulu dari resep atau pilihan tersebut, baru bahan ini bisa dihapus.')
                            ->danger()
                            ->persistent()
                            ->send();

                        $action->cancel();
                    }),
            ]);
    }

    /**
     * Tempat bahan ini dipakai: nama menu (resep) dan nama pilihan menu (bahan tambahan).
     *
     * @return array<int, string>
     */
    public static function pemakaian(Ingredient $ingredient): array
    {
        $menu = Recipe::where('ingredient_id', $ingredient->id)
            ->with('product:id,name')
            ->get()
            ->map(fn ($r) => $r->product?->name)
            ->filter()
            ->unique()
            ->map(fn ($n) => 'resep ' . $n);

        $pilihan = Option::whereNotNull('extra_ingredients')
            ->get()
            ->filter(fn ($o) => collect($o->extra_ingredients)->contains(fn ($e) => (int) ($e['ingredient_id'] ?? 0) === $ingredient->id))
            ->map(fn ($o) => 'pilihan ' . $o->name);

        return $menu->merge($pilihan)->values()->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageIngredients::route('/'),
        ];
    }
}
