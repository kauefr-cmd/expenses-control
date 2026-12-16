<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\ListMonthlyBudgets;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class TableTotalsTest extends TestCase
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
     * @return array<string, array{class-string, class-string<Model>, string}>
     */
    public static function lists(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, FixedExpense::class, 'amount'],
            'contas variáveis' => [ListVariableExpenses::class, VariableExpense::class, 'amount'],
            'salários' => [ListMonthlyBudgets::class, MonthlyBudget::class, 'budget_amount'],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function create(string $model, string $column, float $value, DueMonthly $month = DueMonthly::May, int $year = 2026): void
    {
        $model::factory()->forPeriod($month, $year)->create([$column => $value]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_values_and_total_use_the_brazilian_format_even_with_the_app_in_english(string $page, string $model, string $column): void
    {
        config(['app.locale' => 'en']);
        app()->setLocale('en');

        $record = $model::factory()->forPeriod(DueMonthly::May, 2026)->create([$column => 1200]);

        Livewire::test($page)
            ->assertTableColumnFormattedStateSet($column, "R\$\u{A0}1.200,00", $record)
            ->assertDontSee('R$1,200.00');
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_total_adds_the_records_of_the_filtered_period(string $page, string $model, string $column): void
    {
        $this->create($model, $column, 100.50);
        $this->create($model, $column, 200.25);
        $this->create($model, $column, 999, month: DueMonthly::April);
        $this->create($model, $column, 999, year: 2025);

        Livewire::test($page)
            ->assertTableColumnSummarySet($column, 'total', 300.75)
            ->assertSee('Total');
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_total_follows_the_filters(string $page, string $model, string $column): void
    {
        $this->create($model, $column, 100);
        $this->create($model, $column, 40, month: DueMonthly::April);
        $this->create($model, $column, 7, year: 2025);

        Livewire::test($page)
            ->filterTable('month', 'April')
            ->assertTableColumnSummarySet($column, 'total', 40)
            ->removeTableFilters()
            ->assertTableColumnSummarySet($column, 'total', 147);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_total_is_zero_without_records(string $page, string $model, string $column): void
    {
        Livewire::test($page)
            ->assertTableColumnSummarySet($column, 'total', 0);
    }
}
