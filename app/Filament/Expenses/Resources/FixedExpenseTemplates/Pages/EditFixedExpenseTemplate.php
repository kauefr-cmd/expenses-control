<?php

namespace App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages;

use App\Filament\Expenses\Actions\DeleteUnlessInUseAction;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use Filament\Resources\Pages\EditRecord;

class EditFixedExpenseTemplate extends EditRecord
{
    protected static string $resource = FixedExpenseTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteUnlessInUseAction::make()
                ->inUseMessage(FixedExpenseTemplateResource::IN_USE_MESSAGE),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
