<?php

namespace App\Filament\Expenses\Widgets;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Filament\Widgets\ChartWidget;

class MonthlyEvolution extends ChartWidget
{
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Evolução Mensal';

    protected function getData(): array
    {
        $totals = app(ExpenseSummaryService::class)->monthlyTotals($this->filteredYear());

        return [
            'datasets' => [
                [
                    'label' => 'Gastos Fixos',
                    'data' => $totals['fixed'],
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => '#f59e0b20',
                    'fill' => true,
                ],
                [
                    'label' => 'Gastos Variáveis',
                    'data' => $totals['variable'],
                    'borderColor' => '#ef4444',
                    'backgroundColor' => '#ef444420',
                    'fill' => true,
                ],
            ],
            'labels' => array_map(
                fn (DueMonthly $month): string => $month->shortLabel(),
                DueMonthly::cases(),
            ),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1000,
                    ],
                ],
            ],
        ];
    }
}
