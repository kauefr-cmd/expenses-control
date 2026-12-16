<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Widgets\ExpensesByCategory;
use App\Filament\Expenses\Widgets\MonthlyEvolution;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class UpcomingExpensesTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->actingAsPanelUser();
    }

    private function fixed(int $dueDay, ExpenseStatus $status = ExpenseStatus::Pending, DueMonthly $month = DueMonthly::May, array $attributes = []): FixedExpense
    {
        return FixedExpense::factory()
            ->forPeriod($month, 2026)
            ->withStatus($status)
            ->create(['due_day' => $dueDay, ...$attributes]);
    }

    private function variable(int $dueDay, ExpenseStatus $status = ExpenseStatus::Pending, DueMonthly $month = DueMonthly::May, array $attributes = []): VariableExpense
    {
        return VariableExpense::factory()
            ->forPeriod($month, 2026)
            ->withStatus($status)
            ->create(['due_day' => $dueDay, ...$attributes]);
    }

    public function test_is_on_the_dashboard_right_after_the_stats(): void
    {
        $this->assertSame(
            [StatsOverview::class, UpcomingExpenses::class, ExpensesByCategory::class, MonthlyEvolution::class],
            array_values(Filament::getCurrentPanel()->getWidgets()),
        );
    }

    public function test_lists_overdue_and_next_seven_days_expenses_by_due_date(): void
    {
        $overdue = $this->fixed(5, ExpenseStatus::Overdue, DueMonthly::April);
        $lastWindowDay = $this->variable(27);
        $today = $this->fixed(20);
        $tomorrow = $this->variable(21);

        Livewire::test(UpcomingExpenses::class)
            ->assertSuccessful()
            ->assertSee('Próximos vencimentos')
            ->assertCanSeeTableRecords([
                UpcomingExpenses::recordKey($overdue),
                UpcomingExpenses::recordKey($today),
                UpcomingExpenses::recordKey($tomorrow),
                UpcomingExpenses::recordKey($lastWindowDay),
            ], inOrder: true);
    }

    public function test_leaves_out_paid_expenses_and_those_due_after_seven_days(): void
    {
        $paid = $this->fixed(21, ExpenseStatus::Paid);
        $paidOverdue = $this->variable(10, ExpenseStatus::Paid);
        $afterWindow = $this->fixed(28);
        $nextMonth = $this->variable(1, month: DueMonthly::June);

        Livewire::test(UpcomingExpenses::class)
            ->assertCanNotSeeTableRecords([
                UpcomingExpenses::recordKey($paid),
                UpcomingExpenses::recordKey($paidOverdue),
                UpcomingExpenses::recordKey($afterWindow),
                UpcomingExpenses::recordKey($nextMonth),
            ])
            ->assertSee('Nada a pagar nos próximos 7 dias');
    }

    public function test_does_not_follow_the_dashboard_period_filter(): void
    {
        $expense = $this->fixed(22);

        Livewire::test(UpcomingExpenses::class, ['pageFilters' => ['month' => 'January', 'year' => '2020']])
            ->assertCanSeeTableRecords([UpcomingExpenses::recordKey($expense)]);
    }

    public function test_fixed_and_variable_expenses_with_the_same_id_are_both_listed(): void
    {
        $fixed = $this->fixed(21);
        $variable = $this->variable(22);

        $this->assertSame($fixed->id, $variable->id);

        Livewire::test(UpcomingExpenses::class)
            ->assertCanSeeTableRecords(['fixed-'.$fixed->id, 'variable-'.$variable->id], inOrder: true);
    }

    public function test_shows_the_due_date_highlight_kind_category_and_amount(): void
    {
        config(['app.locale' => 'pt_BR']);

        $category = Category::factory()->create(['name' => 'Moradia']);
        $rent = $this->fixed(20, attributes: ['name' => 'Aluguel', 'amount' => 1500, 'category_id' => $category->id]);
        $installment = $this->variable(23, attributes: [
            'name' => 'Notebook',
            'installments' => 10,
            'current_installment' => 3,
        ]);
        $overdue = $this->variable(18, attributes: ['name' => 'Mercado']);

        Livewire::test(UpcomingExpenses::class)
            ->assertTableColumnFormattedStateSet('due_date', '20/05/2026', UpcomingExpenses::recordKey($rent))
            ->assertTableColumnHasDescription('due_date', 'Vence hoje', UpcomingExpenses::recordKey($rent))
            ->assertTableColumnHasDescription('due_date', 'Vence em 3 dias', UpcomingExpenses::recordKey($installment))
            ->assertTableColumnHasDescription('due_date', 'Atrasada há 2 dias', UpcomingExpenses::recordKey($overdue))
            ->assertTableColumnHasDescription('name', 'Conta fixa', UpcomingExpenses::recordKey($rent))
            ->assertTableColumnHasDescription('name', 'Conta variável, parcela 3 de 10', UpcomingExpenses::recordKey($installment))
            ->assertTableColumnHasDescription('name', 'Conta variável', UpcomingExpenses::recordKey($overdue))
            ->assertTableColumnStateSet('category', 'Moradia', UpcomingExpenses::recordKey($rent))
            ->assertTableColumnFormattedStateSet('amount', "R\$\u{A0}1.500,00", UpcomingExpenses::recordKey($rent));
    }

    public function test_pay_marks_the_expense_as_paid_and_removes_it_from_the_list(): void
    {
        $fixed = $this->fixed(21);
        $variable = $this->variable(21);

        Livewire::test(UpcomingExpenses::class)
            ->callAction(TestAction::make('pay')->table(UpcomingExpenses::recordKey($variable)))
            ->assertNotified('Conta marcada como paga')
            ->assertCanNotSeeTableRecords([UpcomingExpenses::recordKey($variable)])
            ->assertCanSeeTableRecords([UpcomingExpenses::recordKey($fixed)]);

        $this->assertSame(ExpenseStatus::Paid, $variable->fresh()->status);
        $this->assertSame(ExpenseStatus::Pending, $fixed->fresh()->status);
    }

    public function test_pay_an_overdue_expense(): void
    {
        $expense = $this->fixed(10, ExpenseStatus::Overdue);

        Livewire::test(UpcomingExpenses::class)
            ->callAction(TestAction::make('pay')->table(UpcomingExpenses::recordKey($expense)))
            ->assertNotified('Conta marcada como paga');

        $this->assertSame(ExpenseStatus::Paid, $expense->fresh()->status);
    }

    public function test_pay_asks_for_confirmation_with_the_expense_details(): void
    {
        config(['app.locale' => 'pt_BR']);

        $expense = $this->fixed(21, attributes: ['name' => 'Internet', 'amount' => 119.9]);

        Livewire::test(UpcomingExpenses::class)
            ->mountAction(TestAction::make('pay')->table(UpcomingExpenses::recordKey($expense)))
            ->assertMountedActionModalSee('Marcar "Internet" como paga?')
            ->assertMountedActionModalSee("R\$\u{A0}119,90, vencimento em 21/05/2026");

        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status);
    }
}
