<?php

namespace Database\Factories;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FixedExpense>
 */
class FixedExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fixed_expense_template_id' => FixedExpenseTemplate::factory(),
            'name' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 10, 2000),
            'category_id' => Category::factory(),
            'due_day' => fake()->numberBetween(1, 28),
            'month' => fake()->randomElement(DueMonthly::cases()),
            'year' => (int) now()->year,
            'active' => true,
            'status' => ExpenseStatus::Pending,
        ];
    }

    public function forPeriod(DueMonthly $month, int $year): static
    {
        return $this->state(fn (array $attributes) => [
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function withStatus(ExpenseStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
