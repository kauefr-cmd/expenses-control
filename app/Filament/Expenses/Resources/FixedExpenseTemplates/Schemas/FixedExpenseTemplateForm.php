<?php

namespace App\Filament\Expenses\Resources\FixedExpenseTemplates\Schemas;

use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\FormFields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FixedExpenseTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormFields::name(),

                FormFields::money(),

                Select::make('category_id')
                    ->label('Categoria')
                    ->relationship('category', 'name')
                    ->required(),

                FormFields::dueDay(),

                Toggle::make('active')
                    ->label('Ativo')
                    ->default(true),

                Select::make('status')
                    ->label('Status')
                    ->options(ExpenseStatus::class)
                    ->default(ExpenseStatus::Pending)
                    ->required(),
            ]);
    }
}
