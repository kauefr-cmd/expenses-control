<?php

namespace App\Models\Concerns;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait HasDueDate
{
    protected static function bootHasDueDate(): void
    {
        static::saving(function (self $expense): void {
            $expense->syncOverdueStatus();
        });
    }

    public function syncOverdueStatus(?CarbonInterface $today = null): void
    {
        if (! in_array($this->status, [ExpenseStatus::Pending, ExpenseStatus::Overdue], true)) {
            return;
        }

        $this->status = $this->daysUntilDue($today) < 0
            ? ExpenseStatus::Overdue
            : ExpenseStatus::Pending;
    }

    public function dueDate(): CarbonImmutable
    {
        $firstDay = CarbonImmutable::create($this->year, $this->month->number(), 1);

        return $firstDay->setDay(min($this->due_day, $firstDay->daysInMonth));
    }

    public function daysUntilDue(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return (int) $today->diffInDays($this->dueDate(), false);
    }

    #[Scope]
    protected function dueUntil(Builder $query, CarbonInterface $date): void
    {
        $earlierMonths = array_map(
            fn (DueMonthly $month): string => $month->value,
            array_slice(DueMonthly::cases(), 0, $date->month - 1),
        );

        $query->where(fn (Builder $query) => $query
            ->where('year', '<', $date->year)
            ->orWhere(fn (Builder $query) => $query
                ->where('year', $date->year)
                ->whereIn('month', $earlierMonths))
            ->orWhere(fn (Builder $query) => $query
                ->where('year', $date->year)
                ->where('month', DueMonthly::fromNumber($date->month))
                ->when(
                    $date->day < $date->daysInMonth,
                    fn (Builder $query) => $query->where('due_day', '<=', $date->day),
                )));
    }
}
