<?php

namespace App\Filament\Expenses\Resources\Categories\Pages;

use App\Filament\Expenses\Actions\DeleteUnlessInUseAction;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteUnlessInUseAction::make()
                ->inUseMessage(CategoryResource::IN_USE_MESSAGE),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
