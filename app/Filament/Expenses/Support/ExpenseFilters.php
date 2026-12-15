<?php

namespace App\Filament\Expenses\Support;

use App\Enums\ExpenseStatus;
use Filament\Tables\Filters\SelectFilter;

final class ExpenseFilters
{
    public static function status(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label('Status')
            ->options(ExpenseStatus::class)
            ->multiple();
    }

    public static function category(): SelectFilter
    {
        return SelectFilter::make('category')
            ->label('Categoria')
            ->relationship('category', 'name')
            ->multiple()
            ->searchable()
            ->preload();
    }
}
