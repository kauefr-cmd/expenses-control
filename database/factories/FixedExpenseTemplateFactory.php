<?php

namespace Database\Factories;

use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpenseTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FixedExpenseTemplate>
 */
class FixedExpenseTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 10, 2000),
            'category_id' => Category::factory(),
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
