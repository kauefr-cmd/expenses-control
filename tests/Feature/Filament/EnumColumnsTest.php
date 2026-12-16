<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\ListMonthlyBudgets;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class EnumColumnsTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string<Model>}>
     */
    public static function expensePages(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, FixedExpense::class],
            'contas variáveis' => [ListVariableExpenses::class, VariableExpense::class],
        ];
    }

    /**
     * @return array<string, array{class-string, class-string<Model>}>
     */
    public static function periodPages(): array
    {
        return [
            ...self::expensePages(),
            'salários' => [ListMonthlyBudgets::class, MonthlyBudget::class],
        ];
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('expensePages')]
    public function test_month_and_status_columns_use_the_enum_labels(string $page, string $model): void
    {
        $this->travelTo(now()->setDate(2026, 5, 20));

        $record = $model::factory()
            ->forPeriod(DueMonthly::current(), now()->year)
            ->withStatus(ExpenseStatus::Overdue)
            ->create(['due_day' => 10]);

        Livewire::test($page)
            ->assertTableColumnStateSet('month', DueMonthly::current(), $record)
            ->assertTableColumnFormattedStateSet('month', DueMonthly::current()->getLabel(), $record)
            ->assertTableColumnStateSet('status', ExpenseStatus::Overdue, $record)
            ->assertTableColumnFormattedStateSet('status', 'Atrasado', $record);
    }

    public function test_budget_month_column_uses_the_enum_label(): void
    {
        $budget = MonthlyBudget::factory()->forPeriod(DueMonthly::current(), now()->year)->create();

        Livewire::test(ListMonthlyBudgets::class)
            ->assertTableColumnFormattedStateSet('month', DueMonthly::current()->getLabel(), $budget);
    }

    public function test_template_status_column_uses_the_enum_label(): void
    {
        $template = FixedExpenseTemplate::factory()->create(['status' => ExpenseStatus::Paid]);

        Livewire::test(ListFixedExpenseTemplates::class)
            ->assertTableColumnStateSet('status', ExpenseStatus::Paid, $template)
            ->assertTableColumnFormattedStateSet('status', 'Pago', $template);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('periodPages')]
    public function test_sorting_by_month_is_chronological(string $page, string $model): void
    {
        $april = $model::factory()->forPeriod(DueMonthly::April, 2026)->create();
        $january = $model::factory()->forPeriod(DueMonthly::January, 2026)->create();
        $august = $model::factory()->forPeriod(DueMonthly::August, 2026)->create();

        Livewire::test($page)
            ->removeTableFilter('month')
            ->sortTable('month')
            ->assertCanSeeTableRecords([$january, $april, $august], inOrder: true)
            ->sortTable('month', 'desc')
            ->assertCanSeeTableRecords([$august, $april, $january], inOrder: true);
    }
}
