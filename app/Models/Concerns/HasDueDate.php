<?php

namespace App\Models\Concerns;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Data de vencimento de uma conta a partir de month, year e due_day.
 */
trait HasDueDate
{
    /**
     * Um dia que não existe no mês (31 em abril) vence no último dia do mês.
     */
    public function dueDate(): CarbonImmutable
    {
        $firstDay = CarbonImmutable::create($this->year, $this->month->number(), 1);

        return $firstDay->setDay(min($this->due_day, $firstDay->daysInMonth));
    }

    /**
     * Dias até o vencimento: 0 no próprio dia e negativo depois dele.
     */
    public function daysUntilDue(?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return (int) $today->diffInDays($this->dueDate(), false);
    }
}
