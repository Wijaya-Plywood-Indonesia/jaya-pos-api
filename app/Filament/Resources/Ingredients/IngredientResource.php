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
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IngredientResource extends Resource
{
    /** Satuan yang tampil sebagai pilihan tetap. */
    public const SATUAN = ['g', 'ml', 'pcs', 'porsi', 'lembar'];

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
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama bahan')->required()->maxLength(255)
                ->placeholder('Contoh: Gula pasir, Susu cair, Cup'),

            ToggleButtons::make('unit')->label('Satuan stok')->required()
                ->inline()
                ->options(['g' => 'Gram', 'ml' => 'Mililiter', 'pcs' => 'Pcs', 'porsi' => 'Porsi', 'lembar' => 'Lembar', 'lainnya' => 'Lainnya'])
                // Satuan lama di luar pilihan (misalnya butir) tampil sebagai Lainnya
                ->formatStateUsing(fn ($state) => blank($state) || in_array($state, self::SATUAN, true) ? $state : 'lainnya')
                ->dehydrateStateUsing(fn ($state, $get) => $state === 'lainnya' ? mb_strtolower(trim((string) $get('unit_custom'))) : $state)
                ->helperText('Satuan terkecil untuk stok dan resep. Bahan yang dibeli per kg atau liter tetap pilih Gram atau Mililiter.')
                ->live(),
            TextInput::make('unit_custom')->label('Nama satuan')
                ->placeholder('Contoh: kaleng')
                ->maxLength(20)
                ->required(fn ($get) => $get('unit') === 'lainnya')
                ->visible(fn ($get) => $get('unit') === 'lainnya')
                ->dehydrated(false)
                ->afterStateHydrated(function ($component, ?Ingredient $record) {
                    if ($record && ! in_array($record->unit, self::SATUAN, true)) {
                        $component->state($record->unit);
                    }
                }),

            // Harga: pilihan "per kg/liter" tepat di atas kolom harga supaya jelas
            ToggleButtons::make('harga_per')->label('Harga yang akan Anda isi')
                ->inline()
                ->options(fn ($get) => $get('unit') === 'ml'
                    ? ['1' => 'Per ml', '1000' => 'Per liter']
                    : ['1' => 'Per gram', '1000' => 'Per kg'])
                ->default('1')
                ->live()
                ->dehydrated(false)
                ->visible(fn ($get) => in_array($get('unit'), ['g', 'ml'], true)),
            TextInput::make('cost_per_unit')
                ->label('Harga beli')
                ->numeric()->minValue(0)->required()->prefix('Rp')
                ->placeholder('0')
                ->live(onBlur: true)
                ->helperText(function ($get) {
                    $price = (float) ($get('cost_per_unit') ?: 0);
                    $unit = $get('unit');

                    if ($price > 0 && (string) $get('harga_per') === '1000' && in_array($unit, ['g', 'ml'], true)) {
                        $fmt = rtrim(rtrim(number_format($price / 1000, 2, ',', '.'), '0'), ',');

                        return 'Disimpan sebagai Rp ' . $fmt . ' per ' . ($unit === 'ml' ? 'ml' : 'gram') . '.';
                    }

                    return 'Harga ini dipakai untuk menghitung HPP menu. Bisa berubah otomatis saat Isi stok.';
                })
                ->dehydrateStateUsing(fn ($state, $get) => (string) $get('harga_per') === '1000' ? round((float) $state / 1000, 4) : $state),

            TextInput::make('min_stock')->label('Stok minimum')
                ->numeric()->minValue(0)->default(0)
                ->suffix(fn ($get) => $get('unit') === 'lainnya' ? ($get('unit_custom') ?: '') : ($get('unit') ?: ''))
                ->helperText('Di bawah angka ini, bahan ditandai Menipis di aplikasi kasir.'),
            Toggle::make('is_sweetener')->label('Bahan pemanis (gula atau sirup)')
                ->helperText('Pemakaiannya ikut berkurang atau hilang saat kasir memilih Less Sugar atau No Sugar.'),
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
                    ->label('Isi stok')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->modalHeading(fn (Ingredient $record) => 'Isi stok ' . $record->name)
                    ->modalSubmitActionLabel('Tambah stok')
                    ->modalDescription(fn (Ingredient $record) => 'Stok sekarang ' . rtrim(rtrim(number_format((float) $record->current_stock, 3, ',', '.'), '0'), ',') . ' ' . $record->unit
                        . ', harga rata-rata Rp ' . rtrim(rtrim(number_format((float) $record->cost_per_unit, 2, ',', '.'), '0'), ',') . '/' . $record->unit . '.')
                    ->schema(fn (Ingredient $record) => [
                        // Bahan gram atau ml boleh dibeli dalam kg atau liter
                        ToggleButtons::make('qty_unit')
                            ->label('Jumlah dihitung dalam')
                            ->inline()
                            ->options(fn () => $record->unit === 'ml'
                                ? ['1' => 'ml', '1000' => 'liter']
                                : ['1' => 'g', '1000' => 'kg'])
                            ->default('1')
                            ->live()
                            ->visible(in_array($record->unit, ['g', 'ml'], true)),
                        TextInput::make('quantity')
                            ->label('Jumlah yang ditambahkan')
                            ->numeric()
                            ->required()
                            ->minValue(0.001)
                            ->suffix(fn ($get) => self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')))
                            ->live(onBlur: true),
                        Radio::make('price_mode')
                            ->label('Harga yang Anda isi di bawah adalah')
                            ->options(fn ($get) => [
                                'per_unit' => 'Harga per ' . self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')),
                                'total' => 'Total belanja (seluruh jumlah di atas)',
                            ])
                            ->default('per_unit')
                            ->live(),
                        TextInput::make('price')
                            ->label(fn ($get) => $get('price_mode') === 'total' ? 'Total belanja' : 'Harga per ' . self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')))
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->live(onBlur: true)
                            ->helperText(function ($get) use ($record) {
                                $mult = (float) ($get('qty_unit') ?: 1);
                                $qty = (float) ($get('quantity') ?: 0);
                                $price = (float) ($get('price') ?: 0);
                                $fmt = fn (float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');

                                if ($qty <= 0) {
                                    return 'Kosongkan harga bila tidak berubah. Harga bahan dirata-rata dengan stok yang masih ada.';
                                }

                                $info = 'Stok bertambah ' . $fmt($qty * $mult) . ' ' . $record->unit . '.';

                                if ($price <= 0) {
                                    return $info;
                                }

                                $total = $get('price_mode') === 'total' ? $price : $price * $qty;

                                return $info . ' Total belanja Rp ' . $fmt($total) . ', atau Rp ' . $fmt($total / ($qty * $mult)) . ' per ' . $record->unit . '.';
                            }),
                        TextInput::make('note')->label('Catatan')->maxLength(200),
                    ])
                    ->action(function (Ingredient $record, array $data) {
                        $entered = (float) $data['quantity'];
                        $qty = $entered * (float) ($data['qty_unit'] ?? 1);
                        $price = filled($data['price'] ?? null) ? (float) $data['price'] : null;

                        // StockService menerima jumlah dalam satuan dasar dan total belanja
                        $total = $price === null
                            ? null
                            : (($data['price_mode'] ?? 'per_unit') === 'total' ? $price : $price * $entered);

                        app(StockService::class)->restock(
                            $record,
                            $qty,
                            auth()->id(),
                            auth()->user()?->outlet_id,
                            $data['note'] ?? null,
                            $total,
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
    /** Nama satuan beli: g/kg atau ml/liter bila dipilih kelipatan 1000. */
    public static function namaSatuan(string $unit, string $mult): string
    {
        if ($mult === '1000') {
            return $unit === 'ml' ? 'liter' : 'kg';
        }

        return $unit;
    }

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
