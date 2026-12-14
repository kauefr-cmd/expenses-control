<?php

namespace App\Models;

use App\Enums\DueMonthly;
use Database\Factories\MonthlyBudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyBudget extends Model
{
    /** @use HasFactory<MonthlyBudgetFactory> */
    use HasFactory;

    protected $fillable = ['month', 'year', 'budget_amount'];

    protected $casts = [
        'month' => DueMonthly::class,
    ];
}
