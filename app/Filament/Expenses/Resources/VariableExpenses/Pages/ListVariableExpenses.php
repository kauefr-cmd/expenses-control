<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Pages;

use App\Filament\Expenses\Actions\ExportSpreadsheetAction;
use App\Filament\Expenses\Actions\ImportSpreadsheetAction;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Spreadsheets\ExpenseSheets;
use App\Spreadsheets\Imports\VariableExpenseImporter;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVariableExpenses extends ListRecords
{
    protected static string $resource = VariableExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportSpreadsheetAction::make()
                ->sheetColumns(ExpenseSheets::variableExpenses())
                ->baseFileName('contas-variaveis'),
            ImportSpreadsheetAction::make()
                ->importer(VariableExpenseImporter::class)
                ->templateFileName('modelo-contas-variaveis'),
            CreateAction::make(),
        ];
    }
}
