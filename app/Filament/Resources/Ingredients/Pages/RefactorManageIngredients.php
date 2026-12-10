<?php

namespace App\Filament\Resources\Ingredients\Pages;

use App\Filament\Resources\Ingredients\IngredientResource;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\View\View;

class RefactorManageIngredients extends ManageRecords
{
    use AksiBahan;

    protected static string $resource = IngredientResource::class;

    protected string $view = 'filament.ingredients.manage';

    // Header bawaan Filament disembunyikan, diganti header prototipe
    public function getHeader(): ?View
    {
        return view('filament.ingredients.header');
    }

    protected function getViewData(): array
    {
        return ['awal' => $this->daftar()];
    }
}
