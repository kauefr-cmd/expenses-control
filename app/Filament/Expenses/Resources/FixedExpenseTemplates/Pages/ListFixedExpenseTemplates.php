<?php

namespace App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages;

use App\Filament\Expenses\Actions\ExportSpreadsheetAction;
use App\Filament\Expenses\Actions\ImportSpreadsheetAction;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Spreadsheets\ExpenseSheets;
use App\Spreadsheets\Imports\FixedExpenseTemplateImporter;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFixedExpenseTemplates extends ListRecords
{
    protected static string $resource = FixedExpenseTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportSpreadsheetAction::make()
                ->sheetColumns(ExpenseSheets::fixedExpenseTemplates())
                ->baseFileName('gastos-fixos'),
            ImportSpreadsheetAction::make()
                ->importer(FixedExpenseTemplateImporter::class)
                ->templateFileName('modelo-gastos-fixos')
                ->afterImportHint('Para criar as contas deste mês a partir deles, use "Gerar despesas do mês" no painel.'),
            CreateAction::make(),
        ];
    }
}
