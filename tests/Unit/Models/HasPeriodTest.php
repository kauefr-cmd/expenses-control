<?php

namespace Tests\Unit\Models;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HasPeriodTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function periodModels(): array
    {
        return [
            'FixedExpense' => [FixedExpense::class],
            'VariableExpense' => [VariableExpense::class],
            'MonthlyBudget' => [MonthlyBudget::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('periodModels')]
    public function test_for_period_returns_only_records_of_the_given_month_and_year(string $model): void
    {
        $march = DueMonthly::from('March');
        $april = DueMonthly::from('April');

        $expected = $model::factory()->forPeriod($march, 2026)->create();
        $model::factory()->forPeriod($april, 2026)->create();
        $model::factory()->forPeriod($march, 2025)->create();

        $this->assertEquals([$expected->id], $model::forPeriod($march, 2026)->pluck('id')->all());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('periodModels')]
    public function test_for_period_accepts_raw_filter_values(string $model): void
    {
        $expected = $model::factory()->forPeriod(DueMonthly::from('May'), 2026)->create();

        $this->assertEquals([$expected->id], $model::forPeriod('May', '2026')->pluck('id')->all());
    }
}
