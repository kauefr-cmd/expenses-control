<?php

namespace App\Models;

use App\Enums\DueMonthly;
use App\Models\Concerns\HasPeriod;
use Database\Factories\MonthlyBudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyBudget extends Model
{
    /** @use HasFactory<MonthlyBudgetFactory> */
    use HasFactory;

    use HasPeriod;

    protected $fillable = ['month', 'year', 'budget_amount'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => DueMonthly::class,
            'year' => 'integer',
            'budget_amount' => 'decimal:2',
        ];
    }
}
