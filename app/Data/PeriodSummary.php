<?php

namespace App\Data;

final readonly class PeriodSummary
{
    public function __construct(
        public float $salary,
        public float $fixed,
        public float $variable,
        public float $pending,
        public float $paid,
        public float $overdue,
    ) {}

    public function total(): float
    {
        return round($this->fixed + $this->variable, 2);
    }

    public function balance(): float
    {
        return round($this->salary - $this->total(), 2);
    }
}
