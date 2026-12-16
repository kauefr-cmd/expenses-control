<?php

namespace App\Models;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Concerns\HasDueDate;
use App\Models\Concerns\HasPeriod;
use Database\Factories\VariableExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariableExpense extends Model
{
    use HasDueDate;

    /** @use HasFactory<VariableExpenseFactory> */
    use HasFactory;

    use HasPeriod;

    protected $fillable = [
        'name', 'category_id', 'amount', 'due_day',
        'description', 'installments', 'current_installment',
        'installment_group_id', 'year', 'month', 'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'installments' => 'integer',
            'current_installment' => 'integer',
            'month' => DueMonthly::class,
            'year' => 'integer',
            'status' => ExpenseStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
