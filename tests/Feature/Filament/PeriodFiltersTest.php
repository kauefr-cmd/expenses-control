<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Pages\Dashboard;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\ListMonthlyBudgets;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Support\PeriodFilters;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class PeriodFiltersTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string<Model>}>
     */
    public static function lists(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, FixedExpense::class],
            'contas variáveis' => [ListVariableExpenses::class, VariableExpense::class],
            'salários' => [ListMonthlyBudgets::class, MonthlyBudget::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function createFor(string $model, DueMonthly $month, int $year): Model
    {
        return $model::factory()->forPeriod($month, $year)->create();
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_lists_start_on_the_current_month_and_year(string $page, string $model): void
    {
        $current = $this->createFor($model, DueMonthly::May, 2026);
        $sameMonthLastYear = $this->createFor($model, DueMonthly::May, 2025);
        $otherMonth = $this->createFor($model, DueMonthly::April, 2026);

        Livewire::test($page)
            ->assertCanSeeTableRecords([$current])
            ->assertCanNotSeeTableRecords([$sameMonthLastYear, $otherMonth]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_lists_can_be_filtered_by_another_year(string $page, string $model): void
    {
        $current = $this->createFor($model, DueMonthly::May, 2026);
        $lastYear = $this->createFor($model, DueMonthly::May, 2025);

        Livewire::test($page)
            ->filterTable('year', '2025')
            ->assertCanSeeTableRecords([$lastYear])
            ->assertCanNotSeeTableRecords([$current]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_removing_the_year_filter_shows_every_year(string $page, string $model): void
    {
        $current = $this->createFor($model, DueMonthly::May, 2026);
        $lastYear = $this->createFor($model, DueMonthly::May, 2025);
        $otherMonth = $this->createFor($model, DueMonthly::April, 2026);

        Livewire::test($page)
            ->removeTableFilter('year')
            ->assertCanSeeTableRecords([$current, $lastYear])
            ->assertCanNotSeeTableRecords([$otherMonth]);
    }

    public function test_year_options_are_the_years_with_data_plus_the_current_and_next(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::January, 2023)->create();
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->create();
        MonthlyBudget::factory()->forPeriod(DueMonthly::March, 2025)->create();
        VariableExpense::factory()->forPeriod(DueMonthly::December, 2028)->create();

        $this->assertSame(
            [2028 => '2028', 2027 => '2027', 2026 => '2026', 2025 => '2025', 2023 => '2023'],
            PeriodFilters::yearOptions(),
        );
    }

    public function test_dashboard_filters_start_on_the_current_month_and_year(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSet('filters.month', 'May')
            ->assertSet('filters.year', '2026');
    }

    public function test_dashboard_keeps_the_period_from_the_url(): void
    {
        Livewire::withQueryParams(['filters' => ['month' => 'March', 'year' => '2025']])
            ->test(Dashboard::class)
            ->assertSet('filters.month', 'March')
            ->assertSet('filters.year', '2025');
    }

    public function test_dashboard_remembers_the_chosen_period_in_the_session(): void
    {
        Livewire::test(Dashboard::class)
            ->set('filters.month', 'March')
            ->set('filters.year', '2025');

        Livewire::test(Dashboard::class)
            ->assertSet('filters.month', 'March')
            ->assertSet('filters.year', '2025');
    }
}
