<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Widgets\ExpensesByCategory;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\ReadsChartData;
use Tests\TestCase;

class ExpensesByCategoryTest extends TestCase
{
    use ActsAsPanelUser;
    use ReadsChartData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    public function test_shows_the_total_per_category_of_the_filtered_period(): void
    {
        $housing = Category::factory()->create(['name' => 'Moradia', 'color' => '#3b82f6']);
        $food = Category::factory()->create(['name' => 'Alimentação', 'color' => '#10b981']);

        FixedExpense::factory()->for($housing)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 1500]);
        VariableExpense::factory()->for($food)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 200]);
        VariableExpense::factory()->for($housing)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 100]);
        VariableExpense::factory()->for($food)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 999]);

        $data = $this->chartData(
            Livewire::test(ExpensesByCategory::class, ['pageFilters' => ['month' => 'March', 'year' => '2025']]),
        );

        $this->assertSame(['Moradia', 'Alimentação'], $data['labels']);
        $this->assertSame([1600.0, 200.0], $data['datasets'][0]['data']);
        $this->assertSame(['#3b82f6', '#10b981'], $data['datasets'][0]['backgroundColor']);
    }

    public function test_uses_the_current_month_without_filters(): void
    {
        $category = Category::factory()->create(['name' => 'Mercado']);
        VariableExpense::factory()->for($category)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 320]);

        $data = $this->chartData(Livewire::test(ExpensesByCategory::class));

        $this->assertSame(['Mercado'], $data['labels']);
        $this->assertSame([320.0], $data['datasets'][0]['data']);
    }

    public function test_each_slice_keeps_the_color_chosen_for_its_category_even_when_colors_repeat(): void
    {
        $market = Category::factory()->create(['name' => 'Mercado', 'color' => '#10b981']);
        $pharmacy = Category::factory()->create(['name' => 'Farmácia', 'color' => '#10b981']);

        VariableExpense::factory()->for($market)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 500]);
        VariableExpense::factory()->for($pharmacy)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 80]);

        $data = $this->chartData(Livewire::test(ExpensesByCategory::class));

        $this->assertSame(['Mercado', 'Farmácia'], $data['labels']);
        $this->assertSame(['#10b981', '#10b981'], $data['datasets'][0]['backgroundColor']);
    }
}
