<?php

namespace App\Services;

use App\Data\PeriodSummary;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExpenseSummaryService
{
    public function forPeriod(DueMonthly $month, int $year): PeriodSummary
    {
        $fixed = $this->totalsByStatus(FixedExpense::query(), $month, $year);
        $variable = $this->totalsByStatus(VariableExpense::query(), $month, $year);

        return new PeriodSummary(
            salary: $this->money(MonthlyBudget::forPeriod($month, $year)->sum('budget_amount')),
            fixed: $fixed['total'],
            variable: $variable['total'],
            pending: round($fixed['pending'] + $variable['pending'], 2),
            paid: round($fixed['paid'] + $variable['paid'], 2),
            overdue: round($fixed['overdue'] + $variable['overdue'], 2),
        );
    }

    /**
     * @return Collection<int, array{name: string, color: string, total: float}>
     */
    public function totalsByCategory(DueMonthly $month, int $year): Collection
    {
        $fixed = FixedExpense::forPeriod($month, $year)
            ->toBase()
            ->select('category_id', 'amount');

        $variable = VariableExpense::forPeriod($month, $year)
            ->toBase()
            ->select('category_id', 'amount');

        return DB::query()
            ->fromSub($fixed->unionAll($variable), 'expenses')
            ->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->groupBy('categories.id', 'categories.name', 'categories.color')
            ->selectRaw('categories.name as name, categories.color as color, sum(expenses.amount) as total')
            ->orderByDesc('total')
            ->orderBy('categories.name')
            ->orderBy('categories.id')
            ->get()
            ->map(fn (object $row): array => [
                'name' => $row->name,
                'color' => $row->color,
                'total' => $this->money($row->total),
            ]);
    }

    /**
     * @return array{fixed: list<float>, variable: list<float>} doze valores, de janeiro a dezembro
     */
    public function monthlyTotals(int $year): array
    {
        return [
            'fixed' => $this->totalsByMonth(FixedExpense::query(), $year),
            'variable' => $this->totalsByMonth(VariableExpense::query(), $year),
        ];
    }

    /**
     * @return Collection<int, FixedExpense|VariableExpense>
     */
    public function unpaidDueUntil(CarbonInterface $date): Collection
    {
        return collect([FixedExpense::class, VariableExpense::class])
            ->flatMap(fn (string $model): iterable => $model::query()
                ->with('category')
                ->where('status', '!=', ExpenseStatus::Paid)
                ->dueUntil($date)
                ->get())
            ->sortBy([
                fn (FixedExpense|VariableExpense $a, FixedExpense|VariableExpense $b): int => $a->dueDate() <=> $b->dueDate(),
                fn (FixedExpense|VariableExpense $a, FixedExpense|VariableExpense $b): int => strcmp($a->name, $b->name),
            ])
            ->values();
    }

    /**
     * @param  Builder<FixedExpense>|Builder<VariableExpense>  $query
     * @return array{total: float, pending: float, paid: float, overdue: float}
     */
    private function totalsByStatus(Builder $query, DueMonthly $month, int $year): array
    {
        $totals = $query
            ->forPeriod($month, $year)
            ->toBase()
            ->selectRaw('coalesce(sum(amount), 0) as total')
            ->selectRaw('coalesce(sum(case when status = ? then amount else 0 end), 0) as pending', [ExpenseStatus::Pending->value])
            ->selectRaw('coalesce(sum(case when status = ? then amount else 0 end), 0) as paid', [ExpenseStatus::Paid->value])
            ->selectRaw('coalesce(sum(case when status = ? then amount else 0 end), 0) as overdue', [ExpenseStatus::Overdue->value])
            ->first();

        return [
            'total' => $this->money($totals->total),
            'pending' => $this->money($totals->pending),
            'paid' => $this->money($totals->paid),
            'overdue' => $this->money($totals->overdue),
        ];
    }

    /**
     * @param  Builder<FixedExpense>|Builder<VariableExpense>  $query
     * @return list<float>
     */
    private function totalsByMonth(Builder $query, int $year): array
    {
        $totals = $query
            ->where('year', $year)
            ->toBase()
            ->groupBy('month')
            ->selectRaw('month, sum(amount) as total')
            ->pluck('total', 'month');

        return array_map(
            fn (DueMonthly $month): float => $this->money($totals[$month->value] ?? 0),
            DueMonthly::cases(),
        );
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }
}
