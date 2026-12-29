<?php

namespace App\Models;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasDueDate;
use App\Models\Concerns\HasPeriod;
use App\Models\Concerns\HasReceipt;
use App\Models\Concerns\TracksPaymentDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VariableExpense extends Model
{
    use BelongsToUser;
    use HasDueDate;
    use HasFactory;
    use HasPeriod;
    use HasReceipt;
    use TracksPaymentDate;

    protected $fillable = [
        'user_id', 'name', 'category_id', 'amount', 'due_day',
        'description', 'installments', 'current_installment',
        'installment_group_id', 'year', 'month', 'status', 'paid_at', 'receipt_path',
    ];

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
            'paid_at' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function installmentGroup(): HasMany
    {
        return $this->hasMany(self::class, 'installment_group_id', 'installment_group_id');
    }

    public function otherInstallments(): HasMany
    {
        return $this->installmentGroup()->whereKeyNot($this->getKey());
    }
}
