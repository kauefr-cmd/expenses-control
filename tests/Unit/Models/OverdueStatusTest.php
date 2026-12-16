<?php

namespace Tests\Unit\Models;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\User;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OverdueStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));
    }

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
     * @return array<string, array{DueMonthly, int, ExpenseStatus, ExpenseStatus}>
     */
    public static function statusesOnSave(): array
    {
        return [
            'pendente vencida ontem' => [DueMonthly::May, 19, ExpenseStatus::Pending, ExpenseStatus::Overdue],
            'pendente do mês passado' => [DueMonthly::April, 30, ExpenseStatus::Pending, ExpenseStatus::Overdue],
            'pendente que vence hoje' => [DueMonthly::May, 20, ExpenseStatus::Pending, ExpenseStatus::Pending],
            'pendente que vence depois' => [DueMonthly::June, 1, ExpenseStatus::Pending, ExpenseStatus::Pending],
            'atrasada que vence hoje' => [DueMonthly::May, 20, ExpenseStatus::Overdue, ExpenseStatus::Pending],
            'atrasada já vencida' => [DueMonthly::May, 10, ExpenseStatus::Overdue, ExpenseStatus::Overdue],
            'paga vencida' => [DueMonthly::April, 10, ExpenseStatus::Paid, ExpenseStatus::Paid],
            'paga que vence depois' => [DueMonthly::June, 10, ExpenseStatus::Paid, ExpenseStatus::Paid],
        ];
    }

    /**
     * @return array<string, array{class-string<Model>, DueMonthly, int, ExpenseStatus, ExpenseStatus}>
     */
    public static function cases(): array
    {
        $cases = [];

        foreach (self::models() as $modelName => [$model]) {
            foreach (self::statusesOnSave() as $caseName => $case) {
                $cases["{$modelName}: {$caseName}"] = [$model, ...$case];
            }
        }

        return $cases;
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('cases')]
    public function test_the_status_follows_the_due_date_when_saved(string $model, DueMonthly $month, int $dueDay, ExpenseStatus $given, ExpenseStatus $saved): void
    {
        $expense = $model::factory()->forPeriod($month, 2026)->withStatus($given)->create(['due_day' => $dueDay]);

        $this->assertSame($saved, $expense->fresh()->status);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_moving_the_due_date_forward_takes_it_out_of_overdue(string $model): void
    {
        $expense = $model::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 10]);
        $this->assertSame(ExpenseStatus::Overdue, $expense->fresh()->status);

        $expense->update(['due_day' => 28]);

        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_a_pending_expense_turns_overdue_on_the_next_save_after_the_due_day(string $model): void
    {
        $expense = $model::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 25]);
        $this->assertSame(ExpenseStatus::Pending, $expense->fresh()->status);

        $this->travelTo(now()->setDate(2026, 5, 26));
        $expense->update(['name' => 'Renomeada']);

        $this->assertSame(ExpenseStatus::Overdue, $expense->fresh()->status);
    }

    public function test_a_purchase_registered_after_its_due_day_has_the_first_installment_overdue(): void
    {
        $this->actingAs(User::factory()->create());

        app(CreateVariableExpenseInstallments::class)->handle([
            'name' => 'Notebook',
            'amount' => 350.25,
            'category_id' => Category::factory()->create()->id,
            'due_day' => 5,
            'month' => DueMonthly::May,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => 3,
        ]);

        $this->assertSame(
            [ExpenseStatus::Overdue, ExpenseStatus::Pending, ExpenseStatus::Pending],
            VariableExpense::query()->orderBy('current_installment')->pluck('status')->all(),
        );
    }
}
