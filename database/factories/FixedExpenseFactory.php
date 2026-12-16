<?php

namespace Database\Factories;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FixedExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Primeira chave: as relações abaixo usam o mesmo dono.
            'user_id' => fn () => auth()->id() ?? User::factory(),
            'fixed_expense_template_id' => fn (array $attributes) => FixedExpenseTemplate::factory()->state(['user_id' => $attributes['user_id']]),
            'name' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 10, 2000),
            'category_id' => fn (array $attributes) => Category::factory()->state(['user_id' => $attributes['user_id']]),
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
