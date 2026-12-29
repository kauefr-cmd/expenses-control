<?php

namespace App\Filament\Expenses\Resources\FixedExpenses\Schemas;

use App\Filament\Expenses\Support\FormFields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FixedExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormFields::money(),

                Select::make('category_id')
                    ->label('Categoria')
                    ->relationship('category', 'name')
                    ->required(),

                FormFields::dueDay(),

                FormFields::status(),

                FormFields::paidAt(),

                Toggle::make('active')
                    ->label('Ativo')
                    ->default(true),

                FormFields::receipt(),
            ]);
    }
}
