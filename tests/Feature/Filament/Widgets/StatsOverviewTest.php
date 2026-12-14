<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class StatsOverviewTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    private function seedMarch2025(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::March, 2025)->create(['budget_amount' => 6000]);

        FixedExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Paid)->create(['amount' => 2000]);
        FixedExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Pending)->create(['amount' => 500.50]);
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Pending)->create(['amount' => 1234.56]);
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Overdue)->create(['amount' => 99.90]);
    }

    public function test_shows_the_totals_of_the_filtered_period(): void
    {
        $this->seedMarch2025();

        Livewire::test(StatsOverview::class, ['pageFilters' => ['month' => 'March', 'year' => '2025']])
            ->assertSeeInOrder([
                'Salário', 'R$ 6.000,00',
                'Gastos Fixos', 'R$ 2.500,50',
                'Gastos Variáveis', 'R$ 1.334,46',
                'Total Gasto', 'R$ 3.834,96',
                'Contas Pendentes', 'R$ 1.735,06',
                'Contas Atrasadas', 'R$ 99,90', 'Contas vencidas e não pagas',
                'Contas Pagas', 'R$ 2.000,00',
                'Saldo', 'R$ 2.165,04', 'Saldo positivo',
            ]);
    }

    public function test_accepts_the_month_filter_as_an_enum(): void
    {
        $this->seedMarch2025();

        Livewire::test(StatsOverview::class, ['pageFilters' => ['month' => DueMonthly::March, 'year' => 2025]])
            ->assertSee('R$ 6.000,00');
    }

    public function test_uses_the_current_month_without_filters(): void
    {
        $this->seedMarch2025();
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 4321]);

        Livewire::test(StatsOverview::class)
            ->assertSee('R$ 4.321,00')
            ->assertDontSee('R$ 6.000,00');
    }

    public function test_invalid_filters_fall_back_to_the_current_month(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 4321]);

        Livewire::test(StatsOverview::class, ['pageFilters' => ['month' => 'Smarch', 'year' => 'abc']])
            ->assertSee('R$ 4.321,00');
    }

    public function test_shows_a_negative_balance(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 100]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['amount' => 250.75]);

        Livewire::test(StatsOverview::class)
            ->assertSee('R$ -150,75')
            ->assertSee('Saldo negativo');
    }
}
