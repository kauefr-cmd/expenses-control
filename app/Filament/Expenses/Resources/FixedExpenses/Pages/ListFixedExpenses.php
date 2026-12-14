<?php

namespace App\Filament\Expenses\Resources\FixedExpenses\Pages;

use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use Filament\Resources\Pages\ListRecords;

class ListFixedExpenses extends ListRecords
{
    protected static string $resource = FixedExpenseResource::class;
}
