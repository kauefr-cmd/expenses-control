<?php

namespace Tests\Unit\Actions;

use App\Actions\MarkOverdueExpenses;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarkOverdueExpensesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function models(): array
    {
        return [
            'conta fixa' => [FixedExpense::class],
            'conta variável' => [VariableExpense::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function expense(string $model, DueMonthly $month, int $year, int $dueDay, ExpenseStatus $status = ExpenseStatus::Pending): Model
    {
        $firstDayOfMonth = CarbonImmutable::create($year, $month->number(), 1);

        $this->travelTo($status === ExpenseStatus::Overdue ? $firstDayOfMonth->addMonth() : $firstDayOfMonth);

        $expense = $model::factory()
            ->forPeriod($month, $year)
            ->withStatus($status)
            ->create(['due_day' => $dueDay]);

        $this->travelBack();

        return $expense;
    }

    private function markOverdue(int $year, int $month, int $day): int
    {
        return app(MarkOverdueExpenses::class)->handle(CarbonImmutable::create($year, $month, $day));
    }

    private function assertStatus(ExpenseStatus $expected, Model $expense): void
    {
        $this->assertSame($expected, $expense->fresh()->status, "{$expense->month->value}/{$expense->year} dia {$expense->due_day}");
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_marks_pending_expenses_whose_due_date_has_passed(string $model): void
    {
        $lastYear = $this->expense($model, DueMonthly::December, 2025, 28);
        $lastMonth = $this->expense($model, DueMonthly::April, 2026, 30);
        $yesterday = $this->expense($model, DueMonthly::May, 2026, 19);

        $this->assertSame(3, $this->markOverdue(2026, 5, 20));

        $this->assertStatus(ExpenseStatus::Overdue, $lastYear);
        $this->assertStatus(ExpenseStatus::Overdue, $lastMonth);
        $this->assertStatus(ExpenseStatus::Overdue, $yesterday);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_keeps_pending_the_expenses_due_today_or_later(string $model): void
    {
        $today = $this->expense($model, DueMonthly::May, 2026, 20);
        $laterThisMonth = $this->expense($model, DueMonthly::May, 2026, 21);
        $nextMonth = $this->expense($model, DueMonthly::June, 2026, 1);
        $nextYear = $this->expense($model, DueMonthly::January, 2027, 1);

        $this->assertSame(0, $this->markOverdue(2026, 5, 20));

        foreach ([$today, $laterThisMonth, $nextMonth, $nextYear] as $expense) {
            $this->assertStatus(ExpenseStatus::Pending, $expense);
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_does_not_touch_paid_or_already_overdue_expenses(string $model): void
    {
        $paid = $this->expense($model, DueMonthly::March, 2026, 10, ExpenseStatus::Paid);
        $overdue = $this->expense($model, DueMonthly::March, 2026, 10, ExpenseStatus::Overdue);

        $this->assertSame(0, $this->markOverdue(2026, 5, 20));

        $this->assertStatus(ExpenseStatus::Paid, $paid);
        $this->assertStatus(ExpenseStatus::Overdue, $overdue);
    }

    public function test_in_january_only_previous_years_and_past_days_are_overdue(): void
    {
        $december = $this->expense(VariableExpense::class, DueMonthly::December, 2025, 31);
        $earlyJanuary = $this->expense(VariableExpense::class, DueMonthly::January, 2026, 5);
        $lateJanuary = $this->expense(VariableExpense::class, DueMonthly::January, 2026, 15);
        $february = $this->expense(VariableExpense::class, DueMonthly::February, 2026, 1);

        $this->assertSame(2, $this->markOverdue(2026, 1, 10));

        $this->assertStatus(ExpenseStatus::Overdue, $december);
        $this->assertStatus(ExpenseStatus::Overdue, $earlyJanuary);
        $this->assertStatus(ExpenseStatus::Pending, $lateJanuary);
        $this->assertStatus(ExpenseStatus::Pending, $february);
    }

    public function test_a_due_day_missing_from_the_month_is_overdue_from_the_next_month(): void
    {
        $expense = $this->expense(FixedExpense::class, DueMonthly::April, 2026, 31);

        $this->assertSame(0, $this->markOverdue(2026, 4, 30));
        $this->assertStatus(ExpenseStatus::Pending, $expense);

        $this->assertSame(1, $this->markOverdue(2026, 5, 1));
        $this->assertStatus(ExpenseStatus::Overdue, $expense);
    }

    public function test_counts_fixed_and_variable_expenses_and_running_again_marks_nothing(): void
    {
        $this->expense(FixedExpense::class, DueMonthly::April, 2026, 5);
        $this->expense(FixedExpense::class, DueMonthly::April, 2026, 6);
        $this->expense(VariableExpense::class, DueMonthly::April, 2026, 7);

        $this->assertSame(3, $this->markOverdue(2026, 5, 20));
        $this->assertSame(0, $this->markOverdue(2026, 5, 20));
    }
}
