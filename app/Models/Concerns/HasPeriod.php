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

    /**
     * Ordena cronologicamente (ano e, dentro dele, mês de janeiro a dezembro).
     * A coluna `month` guarda o nome em inglês, então a ordem alfabética
     * colocaria "April" antes de "January".
     */
    #[Scope]
    protected function orderByPeriod(Builder $query, string $direction = 'asc'): void
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $months = DueMonthly::cases();

        $monthNumber = 'case '.$query->qualifyColumn('month').' '
            .implode(' ', array_fill(0, count($months), 'when ? then ?'))
            .' end';

        $bindings = array_merge(...array_map(
            fn (DueMonthly $month): array => [$month->value, $month->number()],
            $months,
        ));

        $query
            ->orderBy($query->qualifyColumn('year'), $direction)
            ->orderByRaw("{$monthNumber} {$direction}", $bindings);
    }
}
