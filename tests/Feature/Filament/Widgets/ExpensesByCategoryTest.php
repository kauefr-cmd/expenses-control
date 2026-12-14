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
        $housing = Category::factory()->create(['name' => 'Moradia']);
        $food = Category::factory()->create(['name' => 'Alimentação']);

        FixedExpense::factory()->for($housing)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 1500]);
        VariableExpense::factory()->for($food)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 200]);
        VariableExpense::factory()->for($housing)->forPeriod(DueMonthly::March, 2025)->create(['amount' => 100]);
        VariableExpense::factory()->for($food)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 999]);

        $data = $this->chartData(
            Livewire::test(ExpensesByCategory::class, ['pageFilters' => ['month' => 'March', 'year' => '2025']]),
        );

        $this->assertSame(['Moradia', 'Alimentação'], $data['labels']);
        $this->assertSame([1600.0, 200.0], $data['datasets'][0]['data']);
        $this->assertSame(['#6366f1', '#f59e0b'], $data['datasets'][0]['backgroundColor']);
    }

    public function test_uses_the_current_month_without_filters(): void
    {
        $category = Category::factory()->create(['name' => 'Mercado']);
        VariableExpense::factory()->for($category)->forPeriod(DueMonthly::May, 2026)->create(['amount' => 320]);

        $data = $this->chartData(Livewire::test(ExpensesByCategory::class));

        $this->assertSame(['Mercado'], $data['labels']);
        $this->assertSame([320.0], $data['datasets'][0]['data']);
    }

    public function test_repeats_the_colors_when_there_are_more_categories_than_colors(): void
    {
        foreach (range(1, 12) as $index) {
            VariableExpense::factory()
                ->for(Category::factory()->create(['name' => "Categoria {$index}"]))
                ->forPeriod(DueMonthly::May, 2026)
                ->create(['amount' => 1000 - $index]);
        }

        $colors = $this->chartData(Livewire::test(ExpensesByCategory::class))['datasets'][0]['backgroundColor'];

        $this->assertCount(12, $colors);
        $this->assertSame($colors[0], $colors[10]);
        $this->assertSame($colors[1], $colors[11]);
    }
}
