<?php

namespace App\Models;

use App\Models\Contracts\CanBeInUse;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model implements CanBeInUse
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'color', 'icon'];

    /**
     * @return HasMany<FixedExpense, $this>
     */
    public function fixedExpenses(): HasMany
    {
        return $this->hasMany(FixedExpense::class);
    }

    /**
     * @return HasMany<VariableExpense, $this>
     */
    public function variableExpenses(): HasMany
    {
        return $this->hasMany(VariableExpense::class);
    }

    /**
     * @return HasMany<FixedExpenseTemplate, $this>
     */
    public function fixedExpenseTemplates(): HasMany
    {
        return $this->hasMany(FixedExpenseTemplate::class);
    }

    /**
     * Em uso quando algum gasto fixo, conta fixa ou conta variável
     * pertence à categoria.
     */
    public function isInUse(): bool
    {
        return $this->fixedExpenseTemplates()->exists()
            || $this->fixedExpenses()->exists()
            || $this->variableExpenses()->exists();
    }
}
