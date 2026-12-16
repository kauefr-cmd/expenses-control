<?php

namespace Tests\Unit\Models;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(15, 30));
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
     * @param  class-string<Model>  $model
     */
    private function expense(string $model, ExpenseStatus $status, array $attributes = []): Model
    {
        return $model::factory()
            ->forPeriod(DueMonthly::May, 2026)
            ->withStatus($status)
            ->create(['due_day' => 25, ...$attributes]);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_marking_as_paid_records_today(string $model): void
    {
        $expense = $this->expense($model, ExpenseStatus::Pending);
        $this->assertNull($expense->fresh()->paid_at);

        $expense->update(['status' => ExpenseStatus::Paid]);

        $this->assertSame('2026-05-20', $expense->fresh()->paid_at->toDateString());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_a_payment_date_given_explicitly_is_kept(string $model): void
    {
        $expense = $this->expense($model, ExpenseStatus::Paid, ['paid_at' => '2026-05-12']);

        $this->assertSame('2026-05-12', $expense->fresh()->paid_at->toDateString());

        $expense->update(['name' => 'Renomeada']);

        $this->assertSame('2026-05-12', $expense->fresh()->paid_at->toDateString());
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_leaving_paid_clears_the_payment_date(string $model): void
    {
        $expense = $this->expense($model, ExpenseStatus::Paid, ['paid_at' => '2026-05-12']);

        $expense->update(['status' => ExpenseStatus::Pending]);

        $this->assertNull($expense->fresh()->paid_at);
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_an_unpaid_expense_never_keeps_a_payment_date(string $model): void
    {
        $expense = $this->expense($model, ExpenseStatus::Pending, ['paid_at' => '2026-05-12']);

        $this->assertNull($expense->fresh()->paid_at);
    }
}
