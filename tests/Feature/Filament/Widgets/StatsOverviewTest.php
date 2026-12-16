<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use ReflectionMethod;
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
        $today = now();
        $this->travelTo(now()->setDate(2025, 3, 15));

        MonthlyBudget::factory()->forPeriod(DueMonthly::March, 2025)->create(['budget_amount' => 6000]);

        FixedExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Paid)->create(['amount' => 2000]);
        FixedExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Pending)->create(['amount' => 500.50, 'due_day' => 20]);
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Pending)->create(['amount' => 1234.56, 'due_day' => 25]);
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->withStatus(ExpenseStatus::Overdue)->create(['amount' => 99.90, 'due_day' => 5]);

        $this->travelTo($today);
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

    public function test_adds_up_every_income_of_the_month(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 3000]);
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 1500.50]);

        Livewire::test(StatsOverview::class)
            ->assertSeeInOrder(['Salário', 'R$ 4.500,50']);
    }

    public function test_shows_a_negative_balance(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 100]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['amount' => 250.75]);

        Livewire::test(StatsOverview::class)
            ->assertSee('R$ -150,75')
            ->assertSee('Saldo negativo');
    }

    private function stats(array $filters = []): Collection
    {
        $widget = Livewire::test(StatsOverview::class, ['pageFilters' => $filters])->instance();

        $stats = (new ReflectionMethod($widget, 'getStats'))->invoke($widget);

        return collect($stats)->keyBy(fn (Stat $stat): string => (string) $stat->getLabel());
    }

    private function seedPeriod(DueMonthly $month, int $year, float $salary, float $fixed, float $variable): void
    {
        MonthlyBudget::factory()->forPeriod($month, $year)->create(['budget_amount' => $salary]);
        FixedExpense::factory()->forPeriod($month, $year)->create(['amount' => $fixed]);
        VariableExpense::factory()->forPeriod($month, $year)->create(['amount' => $variable]);
    }

    public function test_compares_salary_and_expenses_with_the_previous_month(): void
    {
        $this->seedPeriod(DueMonthly::April, 2026, salary: 5000, fixed: 2000, variable: 1000);
        $this->seedPeriod(DueMonthly::May, 2026, salary: 6000, fixed: 2500, variable: 800);

        $stats = $this->stats();

        $this->assertSame('+20% em relação a abril', $stats['Salário']->getDescription());
        $this->assertSame('heroicon-o-arrow-trending-up', $stats['Salário']->getDescriptionIcon());
        $this->assertSame('success', $stats['Salário']->getColor());

        $this->assertSame('+25% em relação a abril', $stats['Gastos Fixos']->getDescription());
        $this->assertSame('heroicon-o-arrow-trending-up', $stats['Gastos Fixos']->getDescriptionIcon());
        $this->assertSame('danger', $stats['Gastos Fixos']->getColor());

        $this->assertSame('-20% em relação a abril', $stats['Gastos Variáveis']->getDescription());
        $this->assertSame('heroicon-o-arrow-trending-down', $stats['Gastos Variáveis']->getDescriptionIcon());
        $this->assertSame('success', $stats['Gastos Variáveis']->getColor());

        $this->assertSame('+10% em relação a abril', $stats['Total Gasto']->getDescription());
        $this->assertSame('danger', $stats['Total Gasto']->getColor());
    }

    public function test_a_lower_salary_is_shown_in_red(): void
    {
        $this->seedPeriod(DueMonthly::April, 2026, salary: 6000, fixed: 100, variable: 100);
        $this->seedPeriod(DueMonthly::May, 2026, salary: 4500, fixed: 100, variable: 100);

        $stats = $this->stats();

        $this->assertSame('-25% em relação a abril', $stats['Salário']->getDescription());
        $this->assertSame('heroicon-o-arrow-trending-down', $stats['Salário']->getDescriptionIcon());
        $this->assertSame('danger', $stats['Salário']->getColor());
    }

    public function test_a_change_under_half_a_percent_is_stable(): void
    {
        $this->seedPeriod(DueMonthly::April, 2026, salary: 5000, fixed: 1000, variable: 300);
        $this->seedPeriod(DueMonthly::May, 2026, salary: 5000, fixed: 1004, variable: 300);

        $stats = $this->stats();

        $this->assertSame('Estável em relação a abril', $stats['Salário']->getDescription());
        $this->assertSame('Estável em relação a abril', $stats['Gastos Fixos']->getDescription());
        $this->assertSame('heroicon-o-minus', $stats['Gastos Fixos']->getDescriptionIcon());
        $this->assertSame('gray', $stats['Gastos Fixos']->getColor());
    }

    public function test_says_so_when_the_previous_month_has_nothing_to_compare(): void
    {
        $this->seedPeriod(DueMonthly::May, 2026, salary: 5000, fixed: 1000, variable: 300);

        $stats = $this->stats();

        $this->assertSame('Sem salário em abril', $stats['Salário']->getDescription());
        $this->assertSame('Sem gastos em abril', $stats['Gastos Fixos']->getDescription());
        $this->assertSame('Sem gastos em abril', $stats['Gastos Variáveis']->getDescription());
        $this->assertSame('Sem gastos em abril', $stats['Total Gasto']->getDescription());
        $this->assertNull($stats['Total Gasto']->getDescriptionIcon());
        $this->assertSame('gray', $stats['Total Gasto']->getColor());
    }

    public function test_january_is_compared_with_december_of_the_previous_year(): void
    {
        $this->seedPeriod(DueMonthly::December, 2025, salary: 5000, fixed: 1000, variable: 1000);
        $this->seedPeriod(DueMonthly::January, 2026, salary: 5000, fixed: 1500, variable: 1000);

        $stats = $this->stats(['month' => 'January', 'year' => '2026']);

        $this->assertSame('+50% em relação a dezembro de 2025', $stats['Gastos Fixos']->getDescription());
        $this->assertSame('Estável em relação a dezembro de 2025', $stats['Gastos Variáveis']->getDescription());
    }

    public function test_compares_the_filtered_period_with_the_month_before_it(): void
    {
        $this->seedPeriod(DueMonthly::February, 2025, salary: 4000, fixed: 1000, variable: 500);
        $this->seedPeriod(DueMonthly::March, 2025, salary: 4000, fixed: 1100, variable: 500);

        $stats = $this->stats(['month' => 'March', 'year' => '2025']);

        $this->assertSame('+10% em relação a fevereiro', $stats['Gastos Fixos']->getDescription());
    }
}
