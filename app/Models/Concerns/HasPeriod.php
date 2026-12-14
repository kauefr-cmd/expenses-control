<?php

namespace App\Models\Concerns;

use App\Enums\DueMonthly;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Models organizados por competência (colunas `month` + `year`).
 */
trait HasPeriod
{
    #[Scope]
    protected function forPeriod(Builder $query, DueMonthly|string $month, int|string $year): void
    {
        $query
            ->where('month', $month instanceof DueMonthly ? $month->value : $month)
            ->where('year', (int) $year);
    }
}
