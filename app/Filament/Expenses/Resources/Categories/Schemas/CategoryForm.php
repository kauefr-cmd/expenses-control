<?php

namespace App\Filament\Expenses\Resources\Categories\Schemas;

use App\Filament\Expenses\Support\FormFields;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormFields::name(),
            ]);
    }
}
