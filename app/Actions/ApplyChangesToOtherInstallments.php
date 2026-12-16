<?php

namespace App\Actions;

use App\Models\VariableExpense;
use Illuminate\Support\Facades\DB;

class ApplyChangesToOtherInstallments
{
    public const SHARED_ATTRIBUTES = ['name', 'category_id', 'amount', 'description', 'due_day'];

    public function handle(VariableExpense $installment): int
    {
        return DB::transaction(fn (): int => $installment->otherInstallments()
            ->get()
            ->each(fn (VariableExpense $other) => $other->update($installment->only(self::SHARED_ATTRIBUTES)))
            ->count());
    }
}
