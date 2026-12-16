<?php

namespace App\Filament\Expenses\Widgets;

use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Filament\Widgets\ChartWidget;

class ExpensesByCategory extends ChartWidget
{
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Gastos por Categoria';

    protected function getData(): array
    {
        $totals = app(ExpenseSummaryService::class)
            ->totalsByCategory($this->filteredMonth(), $this->filteredYear());

        return [
            'datasets' => [[
                'label' => 'Gastos',
                'data' => $totals->pluck('total')->all(),
                'backgroundColor' => $totals->pluck('color')->all(),
                'borderColor' => '#1f2937',
                'borderWidth' => 2,
            ]],
            'labels' => $totals->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
