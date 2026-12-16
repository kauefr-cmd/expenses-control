<?php

namespace App\Filament\Expenses\Widgets;

use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Filament\Widgets\ChartWidget;

class ExpensesByCategory extends ChartWidget
{
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 4;

    private const COLORS = [
        '#6366f1', // roxo
        '#f59e0b', // amarelo
        '#ef4444', // vermelho
        '#10b981', // verde
        '#3b82f6', // azul
        '#ec4899', // rosa
        '#8b5cf6', // violeta
        '#14b8a6', // teal
        '#f97316', // laranja
        '#06b6d4', // ciano
    ];

    protected ?string $heading = 'Gastos por Categoria';

    protected function getData(): array
    {
        $totals = app(ExpenseSummaryService::class)
            ->totalsByCategory($this->filteredMonth(), $this->filteredYear());

        return [
            'datasets' => [[
                'label' => 'Gastos',
                'data' => $totals->values()->all(),
                'backgroundColor' => $totals->values()->keys()
                    ->map(fn (int $index): string => self::COLORS[$index % count(self::COLORS)])
                    ->all(),
                'borderColor' => '#1f2937',
                'borderWidth' => 2,
            ]],
            'labels' => $totals->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
