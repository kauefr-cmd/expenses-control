<?php

namespace App\Filament\Expenses\Resources\MonthlyBudgets\Schemas;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Support\FormFields;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class MonthlyBudgetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('month')
                    ->label('Mês')
                    ->required()
                    ->options(DueMonthly::class)
                    ->default(DueMonthly::current()->value),

                FormFields::year(),

                FormFields::money('budget_amount', minValue: 0),
            ]);
    }
}
