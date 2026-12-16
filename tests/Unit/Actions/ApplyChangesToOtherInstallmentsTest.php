<?php

namespace Tests\Unit\Actions;

use App\Actions\ApplyChangesToOtherInstallments;
use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\User;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyChangesToOtherInstallmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAs(User::factory()->create());
    }

    private function purchase(string $name, int $installments, DueMonthly $month = DueMonthly::April, int $dueDay = 25): VariableExpense
    {
        return app(CreateVariableExpenseInstallments::class)->handle([
            'name' => $name,
            'amount' => 300,
            'category_id' => Category::factory()->create()->id,
            'due_day' => $dueDay,
            'description' => 'Loja A',
            'month' => $month,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => $installments,
        ]);
    }

    private function installment(VariableExpense $first, int $number): VariableExpense
    {
        return $first->installmentGroup()->where('current_installment', $number)->sole();
    }

    public function test_copies_the_shared_fields_to_the_other_installments_of_the_purchase(): void
    {
        $first = $this->purchase('Notebook', 3);
        $second = $this->installment($first, 2);
        $second->update(['status' => ExpenseStatus::Paid]);

        $category = Category::factory()->create();
        $second->update([
            'name' => 'Notebook Dell',
            'amount' => 320.50,
            'category_id' => $category->id,
            'description' => 'Loja B',
            'due_day' => 28,
        ]);

        $this->assertSame(2, app(ApplyChangesToOtherInstallments::class)->handle($second));

        foreach ([1, 2, 3] as $number) {
            $installment = $this->installment($first, $number);

            $this->assertSame('Notebook Dell', $installment->name);
            $this->assertSame('320.50', $installment->amount);
            $this->assertSame($category->id, $installment->category_id);
            $this->assertSame('Loja B', $installment->description);
            $this->assertSame(28, $installment->due_day);
            $this->assertSame($number, $installment->current_installment);
            $this->assertSame(3, $installment->installments);
        }

        $this->assertSame(
            [DueMonthly::April, DueMonthly::May, DueMonthly::June],
            $first->installmentGroup()->orderBy('current_installment')->pluck('month')->all(),
        );
        $this->assertSame(ExpenseStatus::Paid, $second->fresh()->status);
    }

    public function test_other_purchases_are_not_touched(): void
    {
        $notebook = $this->purchase('Notebook', 2);
        $phone = $this->purchase('Celular', 2);

        $notebook->update(['name' => 'Notebook Dell']);
        app(ApplyChangesToOtherInstallments::class)->handle($notebook);

        $this->assertSame(['Celular', 'Celular'], $phone->installmentGroup()->pluck('name')->all());
    }

    public function test_a_single_purchase_has_no_other_installment_to_change(): void
    {
        $single = $this->purchase('Mercado', 1);

        $this->assertSame(0, app(ApplyChangesToOtherInstallments::class)->handle($single));
    }

    public function test_moving_the_due_day_updates_the_overdue_status_of_each_installment(): void
    {
        $first = $this->purchase('Geladeira', 3, DueMonthly::May, dueDay: 25);
        $this->assertSame(ExpenseStatus::Pending, $first->fresh()->status);

        $first->update(['due_day' => 10]);
        app(ApplyChangesToOtherInstallments::class)->handle($first);

        $this->assertSame(
            [ExpenseStatus::Overdue, ExpenseStatus::Pending, ExpenseStatus::Pending],
            $first->installmentGroup()->orderBy('current_installment')->pluck('status')->all(),
        );
    }
}
