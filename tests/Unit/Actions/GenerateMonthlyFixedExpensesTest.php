<?php

namespace Tests\Unit\Actions;

use App\Actions\GenerateMonthlyFixedExpenses;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateMonthlyFixedExpensesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 1, 10));
    }

    private function generate(DueMonthly $month = DueMonthly::March, int $year = 2026): int
    {
        return app(GenerateMonthlyFixedExpenses::class)->handle($month, $year);
    }

    public function test_creates_one_pending_expense_per_active_template_copying_its_fields(): void
    {
        $template = FixedExpenseTemplate::factory()->create([
            'name' => 'Aluguel',
            'amount' => 1500.50,
            'due_day' => 10,
            'status' => ExpenseStatus::Paid,
        ]);

        $created = $this->generate(DueMonthly::March, 2026);

        $this->assertSame(1, $created);

        $expense = FixedExpense::sole();

        $this->assertTrue($expense->template->is($template));
        $this->assertSame('Aluguel', $expense->name);
        $this->assertSame('1500.50', $expense->amount);
        $this->assertSame($template->category_id, $expense->category_id);
        $this->assertSame(10, $expense->due_day);
        $this->assertSame(DueMonthly::March, $expense->month);
        $this->assertSame(2026, $expense->year);
        $this->assertSame(ExpenseStatus::Pending, $expense->status);
        $this->assertTrue($expense->active);
    }

    public function test_expenses_already_past_their_due_day_are_generated_as_overdue(): void
    {
        FixedExpenseTemplate::factory()->create(['name' => 'Aluguel', 'due_day' => 5]);
        FixedExpenseTemplate::factory()->create(['name' => 'Internet', 'due_day' => 10]);
        FixedExpenseTemplate::factory()->create(['name' => 'Academia', 'due_day' => 20]);

        $this->generate(DueMonthly::January, 2026);

        $this->assertSame(
            ['Academia' => ExpenseStatus::Pending, 'Aluguel' => ExpenseStatus::Overdue, 'Internet' => ExpenseStatus::Pending],
            FixedExpense::query()->orderBy('name')->get()->mapWithKeys(fn (FixedExpense $expense): array => [$expense->name => $expense->status])->all(),
        );
    }

    public function test_ignores_inactive_templates(): void
    {
        FixedExpenseTemplate::factory()->count(2)->create();
        FixedExpenseTemplate::factory()->inactive()->create();

        $this->assertSame(2, $this->generate());
        $this->assertSame(2, FixedExpense::count());
    }

    public function test_generating_the_same_period_again_creates_nothing_and_keeps_existing_expenses(): void
    {
        FixedExpenseTemplate::factory()->create(['amount' => 100]);

        $this->assertSame(1, $this->generate());

        FixedExpense::sole()->update(['amount' => 120, 'status' => ExpenseStatus::Paid]);

        $this->assertSame(0, $this->generate());

        $expense = FixedExpense::sole();

        $this->assertSame('120.00', $expense->amount);
        $this->assertSame(ExpenseStatus::Paid, $expense->status);
    }

    public function test_only_creates_the_expenses_missing_from_the_period(): void
    {
        $alreadyGenerated = FixedExpenseTemplate::factory()->create();
        FixedExpenseTemplate::factory()->count(2)->create();

        FixedExpense::factory()
            ->for($alreadyGenerated, 'template')
            ->forPeriod(DueMonthly::March, 2026)
            ->create();

        $this->assertSame(2, $this->generate(DueMonthly::March, 2026));
        $this->assertSame(3, FixedExpense::forPeriod(DueMonthly::March, 2026)->count());
    }

    public function test_each_period_is_generated_independently(): void
    {
        FixedExpenseTemplate::factory()->create();

        $this->assertSame(1, $this->generate(DueMonthly::December, 2025));
        $this->assertSame(1, $this->generate(DueMonthly::January, 2026));
        $this->assertSame(1, $this->generate(DueMonthly::December, 2026));

        $this->assertSame(3, FixedExpense::count());
    }

    public function test_returns_zero_when_there_are_no_active_templates(): void
    {
        FixedExpenseTemplate::factory()->inactive()->create();

        $this->assertSame(0, $this->generate());
        $this->assertSame(0, FixedExpense::count());
    }
}
