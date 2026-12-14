<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Pages;

use App\Actions\CreateVariableExpenseInstallments;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVariableExpense extends CreateRecord
{
    protected static string $resource = VariableExpenseResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateVariableExpenseInstallments::class)->handle($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
