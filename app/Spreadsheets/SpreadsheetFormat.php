<?php

namespace App\Spreadsheets;

use Filament\Support\Contracts\HasLabel;

enum SpreadsheetFormat: string implements HasLabel
{
    case Xlsx = 'xlsx';
    case Csv = 'csv';

    public function getLabel(): string
    {
        return match ($this) {
            self::Xlsx => 'Excel (.xlsx)',
            self::Csv => 'CSV (.csv)',
        };
    }

    public function mimeType(): string
    {
        return match ($this) {
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Csv => 'text/csv; charset=UTF-8',
        };
    }
}
