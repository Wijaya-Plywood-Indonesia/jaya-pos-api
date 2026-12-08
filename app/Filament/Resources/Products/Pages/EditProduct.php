<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use App\Filament\Pages\MulaiBerjualan;
use App\Support\Onboarding;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    // Langkah awal "Mulai berjualan": bila simpanan ini baru saja menyelesaikannya, kembali ke daftar langkah
    protected bool $langkahSelesaiSebelumnya = false;

    protected function beforeSave(): void
    {
        $this->langkahSelesaiSebelumnya = Onboarding::menuDone();
    }

    protected function getRedirectUrl(): ?string
    {
        if (! $this->langkahSelesaiSebelumnya && Onboarding::menuDone() && MulaiBerjualan::remaining() > 0) {
            return MulaiBerjualan::getUrl();
        }

        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
