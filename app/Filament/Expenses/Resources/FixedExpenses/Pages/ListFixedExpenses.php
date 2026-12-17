<?php

namespace App\Filament\Expenses\Resources\FixedExpenses\Pages;

use App\Filament\Expenses\Actions\ExportSpreadsheetAction;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Spreadsheets\ExpenseSheets;
use Filament\Resources\Pages\ListRecords;

class ListFixedExpenses extends ListRecords
{
    protected static string $resource = FixedExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportSpreadsheetAction::make()
                ->sheetColumns(ExpenseSheets::fixedExpenses())
                ->baseFileName('contas-fixas'),
        ];
    }
}
