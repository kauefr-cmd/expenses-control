<?php

namespace App\Models\Concerns;

use App\Enums\ExpenseStatus;

trait TracksPaymentDate
{
    protected static function bootTracksPaymentDate(): void
    {
        static::saving(function (self $expense): void {
            $expense->paid_at = $expense->status === ExpenseStatus::Paid
                ? ($expense->paid_at ?? today())
                : null;
        });
    }
}
