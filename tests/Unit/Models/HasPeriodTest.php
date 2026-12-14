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
        $march = DueMonthly::March;
        $april = DueMonthly::April;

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
        $expected = $model::factory()->forPeriod(DueMonthly::May, 2026)->create();

        $this->assertEquals([$expected->id], $model::forPeriod('May', '2026')->pluck('id')->all());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('periodModels')]
    public function test_order_by_period_sorts_by_year_then_calendar_month(string $model): void
    {
        $april = $model::factory()->forPeriod(DueMonthly::April, 2026)->create();
        $december2025 = $model::factory()->forPeriod(DueMonthly::December, 2025)->create();
        $august = $model::factory()->forPeriod(DueMonthly::August, 2026)->create();
        $january = $model::factory()->forPeriod(DueMonthly::January, 2026)->create();

        $chronological = [$december2025->id, $january->id, $april->id, $august->id];

        $this->assertSame($chronological, $model::orderByPeriod()->pluck('id')->all());
        $this->assertSame(array_reverse($chronological), $model::orderByPeriod('desc')->pluck('id')->all());
    }

    public function test_order_by_period_ignores_an_invalid_direction(): void
    {
        $march = FixedExpense::factory()->forPeriod(DueMonthly::March, 2026)->create();
        $february = FixedExpense::factory()->forPeriod(DueMonthly::February, 2026)->create();

        $this->assertSame(
            [$february->id, $march->id],
            FixedExpense::orderByPeriod('asc; drop table fixed_expenses')->pluck('id')->all(),
        );
    }
}
