<?php

namespace App\Models;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasDueDate;
use App\Models\Concerns\HasPeriod;
use App\Models\Concerns\HasReceipt;
use App\Models\Concerns\TracksPaymentDate;
use Database\Factories\FixedExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FixedExpense extends Model
{
    use BelongsToUser;
    use HasDueDate;

    /** @use HasFactory<FixedExpenseFactory> */
    use HasFactory;

    use HasPeriod;
    use HasReceipt;
    use TracksPaymentDate;

    protected $fillable = [
        'user_id', 'name', 'amount', 'due_day', 'category_id',
        'active', 'year', 'status', 'paid_at', 'receipt_path', 'month', 'fixed_expense_template_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'month' => DueMonthly::class,
            'year' => 'integer',
            'status' => ExpenseStatus::class,
            'paid_at' => 'date',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<FixedExpenseTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(FixedExpenseTemplate::class, 'fixed_expense_template_id');
    }
}
