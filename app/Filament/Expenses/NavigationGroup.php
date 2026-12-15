<?php

namespace App\Filament\Expenses;

use Filament\Support\Contracts\HasLabel;

enum NavigationGroup implements HasLabel
{
    case Month;
    case Records;

    public function getLabel(): string
    {
        return match ($this) {
            self::Month => 'Mês',
            self::Records => 'Cadastros',
        };
    }
}
