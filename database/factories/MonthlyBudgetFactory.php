<?php

namespace Database\Factories;

use App\Enums\DueMonthly;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonthlyBudgetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn () => auth()->id() ?? User::factory(),
            'month' => fake()->randomElement(DueMonthly::cases()),
            'year' => (int) now()->year,
            'budget_amount' => fake()->randomFloat(2, 1000, 10000),
        ];
    }

    public function forPeriod(DueMonthly $month, int $year): static
    {
        return $this->state(fn (array $attributes) => [
            'month' => $month,
            'year' => $year,
        ]);
    }
}
