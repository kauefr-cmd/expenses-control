<?php

namespace Database\Factories;

use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FixedExpenseTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => fn () => auth()->id() ?? User::factory(),
            'name' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 10, 2000),
            'category_id' => fn (array $attributes) => Category::factory()->state(['user_id' => $attributes['user_id']]),
            'due_day' => fake()->numberBetween(1, 28),
            'active' => true,
            'status' => ExpenseStatus::Pending,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}
