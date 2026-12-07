<?php

namespace App\Filament\Resources\Cafes\Tables;

use App\Models\User;
use App\Filament\Resources\Cafes\CafeResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CafesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // Urutan penting: withMax/withCount dulu, baru subquery perangkat
                return $query
                    ->with('owner')
                    ->withMax('orders', 'ordered_at')
                    ->withCount('orders')
                    ->addSelect([
                        'devices_count' => DB::table('personal_access_tokens as t')
                            ->join('users as u', 'u.id', '=', 't.tokenable_id')
                            ->where('t.tokenable_type', User::class)
                            ->whereColumn('u.cafe_id', 'cafes.id')
                            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now()))
                            ->selectRaw("count(distinct concat(t.tokenable_id, '|', t.name))"),
                    ]);
            })
            ->columns([
                TextColumn::make('name')->label('Cafe')->searchable()->sortable()->weight('bold'),
                TextColumn::make('owner.email')->label('Owner')->placeholder('-')->searchable(),
                TextColumn::make('slug')->label('Kode cafe')->copyable()->searchable()->toggleable(),
                TextColumn::make('verifikasi')
                    ->label('Email')
                    ->badge()
                    ->state(function ($record) {
                        if ($record->registered_via !== 'self') {
                            return 'Dibuat admin';
                        }

                        return $record->owner?->email_verified_at ? 'Terverifikasi' : 'Belum';
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Terverifikasi' => 'success',
                        'Belum' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('users_count')->label('User')->counts('users')->toggleable(),
                TextColumn::make('devices_count')->label('Perangkat')->default(0)->sortable(),
                TextColumn::make('orders_count')->label('Transaksi')->sortable(),
                TextColumn::make('orders_max_ordered_at')
                    ->label('Transaksi terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->afterStateUpdated(function ($state) {
                        Notification::make()
                            ->title($state
                                ? 'Cafe diaktifkan kembali. Staf perlu login ulang di tablet.'
                                : 'Cafe dinonaktifkan. Login web dan aplikasi diblokir, token tablet dicabut.')
                            ->success()
                            ->send();
                    }),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Cari cafe atau email owner...')
            ->filters([
                TernaryFilter::make('is_active')->label('Status')
                    ->trueLabel('Aktif')->falseLabel('Nonaktif'),
                Filter::make('idle')
                    ->label('Tidak ada transaksi 30 hari terakhir')
                    ->query(fn (Builder $q) => $q->whereDoesntHave(
                        'orders',
                        fn (Builder $o) => $o->where('ordered_at', '>=', now()->subDays(30))
                    )),
                Filter::make('never')
                    ->label('Belum pernah transaksi')
                    ->query(fn (Builder $q) => $q->whereDoesntHave('orders')),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->url(fn ($record) => CafeResource::getUrl('detail', ['record' => $record])),
                EditAction::make(),
            ]);
    }
}
