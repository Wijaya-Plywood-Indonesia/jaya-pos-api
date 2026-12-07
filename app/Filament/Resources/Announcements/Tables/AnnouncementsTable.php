<?php

namespace App\Filament\Resources\Announcements\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable()->weight('bold'),
                TextColumn::make('level')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        'penting' => 'danger',
                        'peringatan' => 'warning',
                        default => 'gray',
                    }),
                ToggleColumn::make('is_active')->label('Tampilkan'),
                TextColumn::make('starts_at')->label('Mulai')->dateTime('d M Y H:i')->placeholder('Langsung'),
                TextColumn::make('ends_at')->label('Selesai')->dateTime('d M Y H:i')->placeholder('Tanpa batas'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
