<?php

namespace App\Filament\Resources\Announcements\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Isi pengumuman')
                ->description('Tampil sebagai banner di atas halaman panel web semua owner dan manager.')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label('Judul singkat')
                        ->required()
                        ->maxLength(120)
                        ->columnSpanFull(),
                    Textarea::make('message')
                        ->label('Isi (opsional)')
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Select::make('level')
                        ->label('Jenis')
                        ->options([
                            'info' => 'Informasi',
                            'peringatan' => 'Peringatan',
                            'penting' => 'Penting',
                        ])
                        ->default('info')
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Tampilkan')
                        ->default(true),
                    DateTimePicker::make('starts_at')
                        ->label('Mulai tampil (kosong = sekarang)'),
                    DateTimePicker::make('ends_at')
                        ->label('Berhenti tampil (kosong = sampai dimatikan)')
                        ->afterOrEqual('starts_at'),
                ]),
        ]);
    }
}
