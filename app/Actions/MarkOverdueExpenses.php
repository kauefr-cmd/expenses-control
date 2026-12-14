<?php

namespace App\Actions;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class MarkOverdueExpenses
{
    /**
     * @return int quantidade de contas marcadas
     */
    public function handle(CarbonInterface $today): int
    {
        return DB::transaction(fn (): int => $this->markOverdue(FixedExpense::query(), $today)
            + $this->markOverdue(VariableExpense::query(), $today));
    }

    /**
     * @param  Builder<FixedExpense>|Builder<VariableExpense>  $query
     */
    private function markOverdue(Builder $query, CarbonInterface $today): int
    {
        $currentMonth = DueMonthly::fromNumber($today->month);

        $earlierMonthsThisYear = array_map(
            fn (DueMonthly $month): string => $month->value,
            array_slice(DueMonthly::cases(), 0, $today->month - 1),
        );

        return $query
            ->where('status', ExpenseStatus::Pending)
            ->where(function (Builder $query) use ($today, $currentMonth, $earlierMonthsThisYear): void {
                $query
                    ->where('year', '<', $today->year)
                    ->orWhere(fn (Builder $query) => $query
                        ->where('year', $today->year)
                        ->whereIn('month', $earlierMonthsThisYear))
                    ->orWhere(fn (Builder $query) => $query
                        ->where('year', $today->year)
                        ->where('month', $currentMonth)
                        ->where('due_day', '<', $today->day));
            })
            ->update(['status' => ExpenseStatus::Overdue]);
    }
}
