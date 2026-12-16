<?php

namespace Tests\Unit\Services;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use App\Services\ExpenseSummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpenseSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 15));
    }

    private function service(): ExpenseSummaryService
    {
        return app(ExpenseSummaryService::class);
    }

    private function fixed(float $amount, ExpenseStatus $status = ExpenseStatus::Pending, DueMonthly $month = DueMonthly::May, int $year = 2026, ?Category $category = null): FixedExpense
    {
        return FixedExpense::factory()
            ->forPeriod($month, $year)
            ->withStatus($status)
            ->for($category ?? Category::factory())
            ->create(['amount' => $amount, 'due_day' => $status === ExpenseStatus::Overdue ? 1 : 28]);
    }

    private function variable(float $amount, ExpenseStatus $status = ExpenseStatus::Pending, DueMonthly $month = DueMonthly::May, int $year = 2026, ?Category $category = null): VariableExpense
    {
        return VariableExpense::factory()
            ->forPeriod($month, $year)
            ->withStatus($status)
            ->for($category ?? Category::factory())
            ->create(['amount' => $amount, 'due_day' => $status === ExpenseStatus::Overdue ? 1 : 28]);
    }

    public function test_period_summary_adds_salary_expenses_and_statuses(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 5000]);

        $this->fixed(1500.10, ExpenseStatus::Paid);
        $this->fixed(200.20, ExpenseStatus::Pending);
        $this->variable(300.30, ExpenseStatus::Pending);
        $this->variable(99.40, ExpenseStatus::Overdue);

        $summary = $this->service()->forPeriod(DueMonthly::May, 2026);

        $this->assertSame(5000.0, $summary->salary);
        $this->assertSame(1700.3, $summary->fixed);
        $this->assertSame(399.7, $summary->variable);
        $this->assertSame(2100.0, $summary->total());
        $this->assertSame(2900.0, $summary->balance());
        $this->assertSame(500.5, $summary->pending);
        $this->assertSame(1500.1, $summary->paid);
        $this->assertSame(99.4, $summary->overdue);
        $this->assertSame($summary->total(), round($summary->pending + $summary->paid + $summary->overdue, 2));
    }

    public function test_period_summary_only_counts_the_requested_month_and_year(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 1000]);
        MonthlyBudget::factory()->forPeriod(DueMonthly::June, 2026)->create(['budget_amount' => 9000]);

        $this->fixed(100);
        $this->fixed(900, month: DueMonthly::April);
        $this->variable(50);
        $this->variable(900, year: 2025);

        $summary = $this->service()->forPeriod(DueMonthly::May, 2026);

        $this->assertSame(1000.0, $summary->salary);
        $this->assertSame(100.0, $summary->fixed);
        $this->assertSame(50.0, $summary->variable);
    }

    public function test_period_summary_of_an_empty_month_is_zero(): void
    {
        $summary = $this->service()->forPeriod(DueMonthly::May, 2026);

        $this->assertSame(0.0, $summary->salary);
        $this->assertSame(0.0, $summary->total());
        $this->assertSame(0.0, $summary->pending);
        $this->assertSame(0.0, $summary->paid);
        $this->assertSame(0.0, $summary->overdue);
        $this->assertSame(0.0, $summary->balance());
    }

    public function test_balance_is_negative_when_expenses_exceed_the_salary(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 100]);
        $this->variable(250.75);

        $this->assertSame(-150.75, $this->service()->forPeriod(DueMonthly::May, 2026)->balance());
    }

    public function test_period_summary_runs_three_queries(): void
    {
        $this->fixed(10);
        $this->variable(20);

        DB::enableQueryLog();
        $this->service()->forPeriod(DueMonthly::May, 2026);

        $this->assertCount(3, DB::getQueryLog());
    }

    public function test_totals_by_category_add_fixed_and_variable_expenses_sorted_by_total(): void
    {
        $housing = Category::factory()->create(['name' => 'Moradia', 'color' => '#3b82f6']);
        $food = Category::factory()->create(['name' => 'Alimentação', 'color' => '#10b981']);
        $leisure = Category::factory()->create(['name' => 'Lazer', 'color' => '#ec4899']);

        $this->fixed(1200, category: $housing);
        $this->variable(300, category: $housing);
        $this->variable(450.50, category: $food);
        $this->fixed(80, category: $food);
        $this->variable(45, category: $leisure);
        $this->variable(999, month: DueMonthly::June, category: $leisure);

        $totals = $this->service()->totalsByCategory(DueMonthly::May, 2026);

        $this->assertSame(
            [
                ['name' => 'Moradia', 'color' => '#3b82f6', 'total' => 1500.0],
                ['name' => 'Alimentação', 'color' => '#10b981', 'total' => 530.5],
                ['name' => 'Lazer', 'color' => '#ec4899', 'total' => 45.0],
            ],
            $totals->all(),
        );
    }

    public function test_categories_with_the_same_name_are_kept_apart(): void
    {
        $home = Category::factory()->create(['name' => 'Casa', 'color' => '#3b82f6']);
        $beachHouse = Category::factory()->create(['name' => 'Casa', 'color' => '#f97316']);

        $this->fixed(1000, category: $home);
        $this->variable(400, category: $beachHouse);

        $this->assertSame(
            [
                ['name' => 'Casa', 'color' => '#3b82f6', 'total' => 1000.0],
                ['name' => 'Casa', 'color' => '#f97316', 'total' => 400.0],
            ],
            $this->service()->totalsByCategory(DueMonthly::May, 2026)->all(),
        );
    }

    public function test_totals_by_category_leave_out_categories_without_expenses_in_the_month(): void
    {
        Category::factory()->create(['name' => 'Sem uso']);
        $this->variable(10, month: DueMonthly::June);

        $this->assertTrue($this->service()->totalsByCategory(DueMonthly::May, 2026)->isEmpty());
    }

    public function test_totals_by_category_run_one_query(): void
    {
        $this->fixed(10);
        $this->variable(20);

        DB::enableQueryLog();
        $this->service()->totalsByCategory(DueMonthly::May, 2026);

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_monthly_totals_have_twelve_months_for_fixed_and_variable(): void
    {
        $this->fixed(100, month: DueMonthly::January);
        $this->fixed(50, month: DueMonthly::January);
        $this->fixed(300, month: DueMonthly::December);
        $this->variable(70.25, month: DueMonthly::March);
        $this->variable(999, month: DueMonthly::March, year: 2025);

        $totals = $this->service()->monthlyTotals(2026);

        $this->assertSame([150.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 300.0], $totals['fixed']);
        $this->assertSame([0.0, 0.0, 70.25, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $totals['variable']);
    }

    public function test_monthly_totals_run_two_queries(): void
    {
        DB::enableQueryLog();
        $this->service()->monthlyTotals(2026);

        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_unpaid_due_until_lists_pending_and_overdue_expenses_of_both_kinds_by_due_date(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['name' => 'Internet', 'due_day' => 25]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['name' => 'Mercado', 'due_day' => 22]);
        FixedExpense::factory()->forPeriod(DueMonthly::April, 2026)->withStatus(ExpenseStatus::Overdue)->create(['name' => 'Luz', 'due_day' => 10]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['name' => 'Farmácia', 'due_day' => 25]);

        $expenses = $this->service()->unpaidDueUntil(CarbonImmutable::parse('2026-05-27'));

        $this->assertSame(['Luz', 'Mercado', 'Farmácia', 'Internet'], $expenses->pluck('name')->all());
        $this->assertInstanceOf(FixedExpense::class, $expenses[0]);
        $this->assertInstanceOf(VariableExpense::class, $expenses[1]);
    }

    public function test_unpaid_due_until_leaves_out_paid_and_later_expenses(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)->create(['due_day' => 21]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)->create(['due_day' => 21]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 28]);
        VariableExpense::factory()->forPeriod(DueMonthly::June, 2026)->create(['due_day' => 1]);

        $this->assertCount(0, $this->service()->unpaidDueUntil(CarbonImmutable::parse('2026-05-27')));
    }

    public function test_unpaid_due_until_loads_the_categories_with_the_expenses(): void
    {
        FixedExpense::factory()->count(2)->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 21]);
        VariableExpense::factory()->count(2)->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 21]);

        DB::enableQueryLog();
        $expenses = $this->service()->unpaidDueUntil(CarbonImmutable::parse('2026-05-27'));
        $expenses->each(fn (FixedExpense|VariableExpense $expense) => $expense->category->name);

        $this->assertCount(4, $expenses);
        $this->assertCount(4, DB::getQueryLog());
    }
}
