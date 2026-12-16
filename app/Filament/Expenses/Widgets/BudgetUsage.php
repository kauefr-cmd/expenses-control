<?php

namespace App\Filament\Expenses\Widgets;

use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Support\Money;
use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Filament\Widgets\Concerns\CanPoll;
use Filament\Widgets\Widget;

class BudgetUsage extends Widget
{
    use CanPoll;
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.expenses.widgets.budget-usage';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $month = $this->filteredMonth();
        $year = $this->filteredYear();

        $summary = app(ExpenseSummaryService::class)->forPeriod($month, $year);
        $total = $summary->total();
        $balance = $summary->balance();

        $scale = max($summary->salary, $total);

        $segments = array_map(
            fn (ExpenseStatus $status, float $amount): array => [
                'label' => $status->getLabel(),
                'amount' => Money::format($amount),
                'color' => $status->getColor(),
                'width' => $scale > 0 ? round($amount / $scale * 100, 2) : 0,
            ],
            [ExpenseStatus::Paid, ExpenseStatus::Pending, ExpenseStatus::Overdue],
            [$summary->paid, $summary->pending, $summary->overdue],
        );

        return [
            'period' => "{$month->getLabel()}/{$year}",
            'hasSalary' => $summary->salary > 0,
            'percent' => $summary->salary > 0 ? (int) round($total / $summary->salary * 100) : null,
            'total' => Money::format($total),
            'salary' => Money::format($summary->salary),
            'segments' => $segments,
            'isOverBudget' => $balance < 0,
            'remaining' => Money::format(abs($balance)),
            'createSalaryUrl' => MonthlyBudgetResource::getUrl('create'),
        ];
    }
}
