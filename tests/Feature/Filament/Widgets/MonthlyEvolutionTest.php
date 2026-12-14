<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Widgets\MonthlyEvolution;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\ReadsChartData;
use Tests\TestCase;

class MonthlyEvolutionTest extends TestCase
{
    use ActsAsPanelUser;
    use ReadsChartData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    public function test_shows_twelve_months_of_the_filtered_year(): void
    {
        $this->travelTo(now()->setDate(2026, 5, 20));

        FixedExpense::factory()->forPeriod(DueMonthly::January, 2025)->create(['amount' => 1000]);
        FixedExpense::factory()->forPeriod(DueMonthly::January, 2025)->create(['amount' => 250]);
        VariableExpense::factory()->forPeriod(DueMonthly::June, 2025)->create(['amount' => 80.40]);
        VariableExpense::factory()->forPeriod(DueMonthly::June, 2026)->create(['amount' => 999]);

        $data = $this->chartData(
            Livewire::test(MonthlyEvolution::class, ['pageFilters' => ['month' => 'March', 'year' => '2025']]),
        );

        $this->assertSame(['Gastos Fixos', 'Gastos Variáveis'], array_column($data['datasets'], 'label'));
        $this->assertSame([1250.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $data['datasets'][0]['data']);
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0, 80.4, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $data['datasets'][1]['data']);
    }

    public function test_month_labels_are_in_portuguese_even_at_the_end_of_the_month(): void
    {
        // Em 31/01, now()->setMonth(2) vira 03/03: os rótulos repetiam "Mar".
        $this->travelTo(now()->setDate(2026, 1, 31));

        $data = $this->chartData(Livewire::test(MonthlyEvolution::class));

        $this->assertSame(
            ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            $data['labels'],
        );
    }

    public function test_uses_the_current_year_without_filters(): void
    {
        $this->travelTo(now()->setDate(2026, 5, 20));

        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['amount' => 700]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2025)->create(['amount' => 999]);

        $data = $this->chartData(Livewire::test(MonthlyEvolution::class));

        $this->assertSame(700.0, $data['datasets'][0]['data'][4]);
        $this->assertSame(700.0, array_sum($data['datasets'][0]['data']));
    }
}
