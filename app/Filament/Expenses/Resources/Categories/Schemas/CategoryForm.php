<?php

namespace App\Filament\Expenses\Resources\Categories\Schemas;

use App\Filament\Expenses\Support\CategoryColors;
use App\Filament\Expenses\Support\FormFields;
use Filament\Forms\Components\ColorPicker;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormFields::name(),

                ColorPicker::make('color')
                    ->label('Cor')
                    ->hex()
                    ->required()
                    ->regex('/^#[0-9a-fA-F]{6}$/')
                    ->validationMessages(['regex' => 'Use uma cor no formato #RRGGBB.'])
                    ->default(fn (): string => CategoryColors::next()),
            ]);
    }
}
