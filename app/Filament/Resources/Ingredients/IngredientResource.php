<?php

namespace App\Filament\Resources\Ingredients;

use App\Filament\Resources\Ingredients\Pages\ManageIngredients;
use App\Filament\Resources\Ingredients\Pages\RefactorManageIngredients;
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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
        $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');

        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama bahan')->required()->maxLength(255)
                ->autofocus()
                ->placeholder('Contoh: Gula pasir, Susu cair, Cup')
                ->live(onBlur: true)
                // Bahan bernama gula atau sirup otomatis ditandai sebagai pemanis
                ->afterStateUpdated(function ($state, Set $set, string $operation) {
                    if ($operation === 'create' && preg_match('/gula|sirup|syrup|sugar/i', (string) $state)) {
                        $set('is_sweetener', true);
                    }
                }),

            ToggleButtons::make('unit')->label('Satuan stok')->required()
                ->inline()
                ->default('g')
                ->options(['g' => 'Gram', 'ml' => 'Mililiter', 'pcs' => 'Pcs', 'porsi' => 'Porsi', 'lembar' => 'Lembar', 'lainnya' => 'Lainnya'])
                // Satuan lama di luar pilihan (misalnya butir) tampil sebagai Lainnya
                ->formatStateUsing(fn($state) => blank($state) || in_array($state, self::SATUAN, true) ? $state : 'lainnya')
                ->dehydrateStateUsing(fn($state, Get $get) => $state === 'lainnya' ? mb_strtolower(trim((string) $get('unit_custom'))) : $state)
                ->helperText('Pilih satuan terkecil. Bahan yang dibeli per kg atau liter tetap pilih Gram atau Mililiter.')
                ->live()
                // Cegah pilihan "per kg" terbawa saat satuan diganti
                ->afterStateUpdated(fn(Set $set) => $set('harga_per', '1'))
                // Hanya komponen yang bergantung pada satuan yang dirender ulang
                ->partiallyRenderComponentsAfterStateUpdated(['cost_per_unit', 'harga_per', 'min_stock']),

            // Muncul atau hilang di sisi browser, tanpa menunggu server
            TextInput::make('unit_custom')->label('Nama satuan')
                ->placeholder('Contoh: kaleng')
                ->maxLength(20)
                ->required(fn(Get $get) => $get('unit') === 'lainnya')
                ->visibleJs(<<<'JS'
                    $get('unit') === 'lainnya'
                JS)
                ->dehydrated(false)
                ->afterStateHydrated(function ($component, ?Ingredient $record) {
                    if ($record && ! in_array($record->unit, self::SATUAN, true)) {
                        $component->state($record->unit);
                    }
                }),

            // Harga dan satuan harga dalam satu baris
            Grid::make(3)->schema([
                TextInput::make('cost_per_unit')
                    ->key('cost_per_unit')
                    ->label(function (Get $get) {
                        $u = $get('unit');
                        $per = match (true) {
                            $u === 'lainnya' => $get('unit_custom') ?: 'satuan',
                            in_array($u, ['g', 'ml'], true) => (string) $get('harga_per') === '1000'
                                ? ($u === 'ml' ? 'liter' : 'kg')
                                : ($u === 'ml' ? 'ml' : 'gram'),
                            default => $u ?: 'satuan',
                        };

                        return 'Harga beli per ' . $per;
                    })
                    ->numeric()->minValue(0)->required()->prefix('Rp')
                    ->placeholder('0')
                    ->live(onBlur: true)
                    ->columnSpan(fn(Get $get) => in_array($get('unit'), ['g', 'ml'], true) ? 2 : 3)
                    ->helperText(function (Get $get) use ($fmt) {
                        $price = (float) ($get('cost_per_unit') ?: 0);
                        $unit = $get('unit');

                        if ($price <= 0) {
                            return 'Dipakai untuk menghitung HPP menu. Bisa berubah otomatis saat Isi stok.';
                        }

                        $teks = 'Rp ' . $fmt($price);

                        if ((string) $get('harga_per') === '1000' && in_array($unit, ['g', 'ml'], true)) {
                            return $teks . ' per ' . ($unit === 'ml' ? 'liter' : 'kg')
                                . ' disimpan sebagai Rp ' . $fmt($price / 1000)
                                . ' per ' . ($unit === 'ml' ? 'ml' : 'gram') . '.';
                        }

                        return $teks . '.';
                    })
                    ->dehydrateStateUsing(fn($state, Get $get) => (string) $get('harga_per') === '1000' && in_array($get('unit'), ['g', 'ml'], true)
                        ? round((float) $state / 1000, 4)
                        : $state),

                Select::make('harga_per')
                    ->key('harga_per')
                    ->label('Harga per')
                    ->options(fn(Get $get) => $get('unit') === 'ml'
                        ? ['1' => 'ml', '1000' => 'liter']
                        : ['1' => 'gram', '1000' => 'kg'])
                    ->default('1')
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->dehydrated(false)
                    ->visibleJs(<<<'JS'
                        ['g', 'ml'].includes($get('unit'))
                    JS),
            ]),

            TextInput::make('min_stock')->label('Stok minimum')
                ->key('min_stock')
                ->numeric()->minValue(0)->default(0)
                ->live(onBlur: true)
                ->suffix(fn(Get $get) => $get('unit') === 'lainnya' ? ($get('unit_custom') ?: '') : ($get('unit') ?: ''))
                ->helperText(function (Get $get) use ($fmt) {
                    $n = (float) ($get('min_stock') ?: 0);
                    $dasar = 'Di bawah angka ini, bahan ditandai Menipis di aplikasi kasir.';

                    if ($n >= 1000 && in_array($get('unit'), ['g', 'ml'], true)) {
                        return 'Sama dengan ' . $fmt($n / 1000) . ($get('unit') === 'ml' ? ' liter' : ' kg') . '. ' . $dasar;
                    }

                    return $dasar;
                }),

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
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format((float) $state, 0, ',', '.')),
                TextColumn::make('current_stock')->label('Stok')->numeric(decimalPlaces: 1),
                TextColumn::make('min_stock')->label('Minimum')->numeric(decimalPlaces: 1),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn(Ingredient $record) => $record->current_stock <= 0
                        ? 'Habis'
                        : ($record->current_stock <= $record->min_stock ? 'Menipis' : 'Aman'))
                    ->color(fn(string $state) => match ($state) {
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
                    ->modalHeading(fn(Ingredient $record) => 'Riwayat ' . $record->name)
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
                            // Jumlah pembelian yang sudah dibatalkan, untuk label Dibatalkan di riwayat
                            'cancelled' => app(StockService::class)->cancelledMap(
                                $rows->where('type', 'purchase')->pluck('id')
                            ),
                        ]);
                    }),
                // Menambah stok dan mencatatnya sebagai pembelian (biaya)
                Action::make('restock')
                    ->label('Isi stok')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->modalHeading(fn(Ingredient $record) => 'Isi stok ' . $record->name)
                    ->modalSubmitActionLabel('Tambah stok')
                    ->modalDescription(fn(Ingredient $record) => 'Stok sekarang ' . rtrim(rtrim(number_format((float) $record->current_stock, 3, ',', '.'), '0'), ',') . ' ' . $record->unit
                        . ', harga rata-rata Rp ' . rtrim(rtrim(number_format((float) $record->cost_per_unit, 2, ',', '.'), '0'), ',') . '/' . $record->unit . '.')
                    ->schema(fn(Ingredient $record) => [
                        // Bahan gram atau ml boleh dibeli dalam kg atau liter
                        ToggleButtons::make('qty_unit')
                            ->label('Jumlah dihitung dalam')
                            ->inline()
                            ->options(fn() => $record->unit === 'ml'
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
                            ->suffix(fn($get) => self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')))
                            ->live(onBlur: true),
                        Radio::make('price_mode')
                            ->label('Harga yang Anda isi di bawah adalah')
                            ->options(fn($get) => [
                                'per_unit' => 'Harga per ' . self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')),
                                'total' => 'Total belanja (seluruh jumlah di atas)',
                            ])
                            ->default('per_unit')
                            ->live(),
                        TextInput::make('price')
                            ->label(fn($get) => $get('price_mode') === 'total' ? 'Total belanja' : 'Harga per ' . self::namaSatuan($record->unit, (string) ($get('qty_unit') ?: '1')))
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->live(onBlur: true)
                            ->helperText(function ($get) use ($record) {
                                $mult = (float) ($get('qty_unit') ?: 1);
                                $qty = (float) ($get('quantity') ?: 0);
                                $price = (float) ($get('price') ?: 0);
                                $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');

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
                // Membatalkan pembelian yang tidak jadi: stok dan harga rata-rata dihitung ulang
                Action::make('batal_beli')
                    ->label('Batalkan pembelian')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->modalHeading(fn(Ingredient $record) => 'Batalkan pembelian ' . $record->name)
                    ->modalDescription('Stok dikurangi dan harga rata-rata dihitung ulang tanpa pembelian yang dibatalkan. Catatan pembelian tidak dihapus, tetapi ditandai Dibatalkan di Riwayat.')
                    ->modalSubmitActionLabel('Batalkan pembelian')
                    ->schema(function (Ingredient $record) {
                        $pembelian = app(StockService::class)->cancellablePurchases($record);
                        $pertama = $pembelian->first();
                        $fmt = fn(float $n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
                        $rp = fn(float $n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');

                        $opsi = $pembelian->mapWithKeys(fn($m) => [
                            $m->id => $m->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i')
                                . ' · ' . $fmt($m->quantity) . ' ' . $record->unit
                                . ' @ Rp ' . $rp($m->unit_cost)
                                . ($m->sisa < $m->quantity ? ' (sisa ' . $fmt($m->sisa) . ')' : ''),
                        ])->all();

                        return [
                            Select::make('movement_id')
                                ->label('Pembelian yang dibatalkan')
                                ->options($opsi)
                                ->default($pertama?->id)
                                ->placeholder('Tidak ada pembelian yang bisa dibatalkan')
                                ->required()
                                ->native(false)
                                ->selectablePlaceholder(false)
                                ->live()
                                ->afterStateUpdated(fn($state, Set $set) => $set(
                                    'quantity',
                                    $pembelian->firstWhere('id', (int) $state)?->sisa
                                )),
                            TextInput::make('quantity')
                                ->label('Jumlah yang dibatalkan')
                                ->numeric()
                                ->required()
                                ->default($pertama?->sisa)
                                ->minValue(0.001)
                                ->maxValue(fn(Get $get) => (float) ($pembelian->firstWhere('id', (int) $get('movement_id'))?->sisa ?? 0))
                                ->suffix($record->unit)
                                ->live(onBlur: true)
                                ->helperText(function (Get $get) use ($record, $pembelian, $fmt, $rp) {
                                    $m = $pembelian->firstWhere('id', (int) $get('movement_id'));
                                    $qty = (float) ($get('quantity') ?: 0);

                                    if (! $m || $qty <= 0) {
                                        return 'Isi jumlah yang tidak jadi dibeli.';
                                    }

                                    $stok = (float) $record->current_stock;

                                    if ($qty > $stok) {
                                        return 'Stok sekarang hanya ' . $fmt($stok) . ' ' . $record->unit . '. Sebagian sudah terpakai, gunakan Koreksi stok.';
                                    }

                                    [$stokBaru, $hargaBaru] = StockService::hitungBatalBeli(
                                        $stok,
                                        (float) $record->cost_per_unit,
                                        $qty,
                                        (float) $m->unit_cost,
                                    );

                                    return 'Stok ' . $fmt($stok) . ' menjadi ' . $fmt($stokBaru) . ' ' . $record->unit
                                        . '. Harga rata-rata Rp ' . $rp((float) $record->cost_per_unit) . ' menjadi Rp ' . $rp($hargaBaru) . '/' . $record->unit . '.';
                                }),
                            TextInput::make('reason')
                                ->label('Alasan (opsional)')
                                ->placeholder('Contoh: barang tidak jadi dikirim')
                                ->maxLength(200),
                        ];
                    })
                    ->action(function (Ingredient $record, array $data, Action $action) {
                        $movement = StockMovement::where('ingredient_id', $record->id)->find($data['movement_id']);

                        if (! $movement) {
                            Notification::make()->title('Catatan pembelian tidak ditemukan')->danger()->send();
                            $action->halt();
                        }

                        try {
                            app(StockService::class)->cancelPurchase(
                                $movement,
                                (float) $data['quantity'],
                                auth()->id(),
                                $data['reason'] ?? null,
                            );
                        } catch (\DomainException $e) {
                            Notification::make()->title('Pembelian tidak bisa dibatalkan')->body($e->getMessage())->danger()->persistent()->send();
                            $action->halt();
                        }

                        Notification::make()->title('Pembelian ' . $record->name . ' dibatalkan')->success()->send();
                    }),
                // Menyamakan stok sistem dengan hasil hitung di rak (stok opname)
                Action::make('opname')
                    ->label('Koreksi stok')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('gray')
                    ->modalHeading(fn(Ingredient $record) => 'Koreksi stok ' . $record->name)
                    ->schema(fn(Ingredient $record) => [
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

    /** Nama satuan beli: g/kg atau ml/liter bila dipilih kelipatan 1000. */
    public static function namaSatuan(string $unit, string $mult): string
    {
        if ($mult === '1000') {
            return $unit === 'ml' ? 'liter' : 'kg';
        }

        return $unit;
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
            ->map(fn($r) => $r->product?->name)
            ->filter()
            ->unique()
            ->map(fn($n) => 'resep ' . $n);

        $pilihan = Option::whereNotNull('extra_ingredients')
            ->get()
            ->filter(fn($o) => collect($o->extra_ingredients)->contains(fn($e) => (int) ($e['ingredient_id'] ?? 0) === $ingredient->id))
            ->map(fn($o) => 'pilihan ' . $o->name);

        return $menu->merge($pilihan)->values()->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => RefactorManageIngredients::route('/'),
        ];
    }
}
