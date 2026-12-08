<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Pages\MulaiBerjualan;
use App\Support\Onboarding;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    // Langkah awal "Mulai berjualan": bila simpanan ini baru saja menyelesaikannya, kembali ke daftar langkah
    protected bool $langkahSelesaiSebelumnya = false;

    protected function beforeCreate(): void
    {
        $this->langkahSelesaiSebelumnya = Onboarding::cashierDone();
    }

    protected function getRedirectUrl(): string
    {
        if (! $this->langkahSelesaiSebelumnya && Onboarding::cashierDone() && MulaiBerjualan::remaining() > 0) {
            return MulaiBerjualan::getUrl();
        }

        return $this->getResource()::getUrl('index');
    }
}
