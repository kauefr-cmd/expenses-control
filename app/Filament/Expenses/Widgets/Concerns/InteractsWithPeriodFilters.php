<?php

namespace App\Filament\Expenses\Widgets\Concerns;

use App\Enums\DueMonthly;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Lê o mês e o ano escolhidos nos filtros do dashboard, com o mês atual
 * como padrão.
 */
trait InteractsWithPeriodFilters
{
    use InteractsWithPageFilters;

    protected function filteredMonth(): DueMonthly
    {
        $month = $this->pageFilters['month'] ?? null;

        if ($month instanceof DueMonthly) {
            return $month;
        }

        return DueMonthly::tryFrom((string) $month) ?? DueMonthly::current();
    }

    protected function filteredYear(): int
    {
        $year = $this->pageFilters['year'] ?? null;

        return is_numeric($year) ? (int) $year : now()->year;
    }
}
