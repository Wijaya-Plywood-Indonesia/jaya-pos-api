<?php

namespace App\Filament\Resources\Cafes\Pages;

use App\Filament\Resources\Cafes\CafeResource;
use Filament\Resources\Pages\EditRecord;

class EditCafe extends EditRecord
{
    protected static string $resource = CafeResource::class;

    protected function getHeaderActions(): array
    {
        // Tombol hapus bawaan dilepas: menghapus cafe tanpa membersihkan akun dan fotonya meninggalkan
        // data pelanggan. Penghapusan permanen ada di halaman Detail Cafe (tombol "Hapus data cafe").
        return [];
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
