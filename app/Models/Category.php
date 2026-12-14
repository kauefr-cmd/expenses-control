<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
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
}
