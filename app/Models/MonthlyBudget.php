<?php

namespace App\Models;

use App\Enums\DueMonthly;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasPeriod;
use Database\Factories\MonthlyBudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyBudget extends Model
{
    use BelongsToUser;

    /** @use HasFactory<MonthlyBudgetFactory> */
    use HasFactory;

    use HasPeriod;

    protected $fillable = ['user_id', 'month', 'year', 'budget_amount'];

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
