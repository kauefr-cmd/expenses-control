<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Contracts\CanBeInUse;
use Database\Factories\FixedExpenseTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FixedExpenseTemplate extends Model implements CanBeInUse
{
    use BelongsToUser;

    /** @use HasFactory<FixedExpenseTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'amount', 'due_day',
        'status', 'category_id', 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'status' => ExpenseStatus::class,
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
     * @return HasMany<FixedExpense, $this>
     */
    public function fixedExpenses(): HasMany
    {
        return $this->hasMany(FixedExpense::class);
    }

    public function isInUse(): bool
    {
        return $this->fixedExpenses()->exists();
    }
}
