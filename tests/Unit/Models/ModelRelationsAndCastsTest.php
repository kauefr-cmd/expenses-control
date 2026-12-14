<?php

namespace Tests\Unit\Models;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsAndCastsTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixed_expense_belongs_to_its_template_and_category(): void
    {
        $expense = FixedExpense::factory()->create();

        $this->assertInstanceOf(FixedExpenseTemplate::class, $expense->template);
        $this->assertTrue($expense->template->is(FixedExpenseTemplate::find($expense->fixed_expense_template_id)));
        $this->assertInstanceOf(Category::class, $expense->category);
    }

    public function test_template_has_many_fixed_expenses(): void
    {
        $template = FixedExpenseTemplate::factory()->create();
        FixedExpense::factory()->forPeriod(DueMonthly::from('January'), 2026)->for($template, 'template')->create();
        FixedExpense::factory()->forPeriod(DueMonthly::from('February'), 2026)->for($template, 'template')->create();

        $this->assertCount(2, $template->fixedExpenses);
    }

    public function test_category_has_many_expenses_and_templates(): void
    {
        $category = Category::factory()->create();
        FixedExpense::factory()->for($category)->create();
        VariableExpense::factory()->for($category)->count(2)->create();
        FixedExpenseTemplate::factory()->for($category)->create();

        $this->assertCount(1, $category->fixedExpenses);
        $this->assertCount(2, $category->variableExpenses);
        // o template do FixedExpense acima pertence a outra categoria
        $this->assertCount(1, $category->fixedExpenseTemplates);
    }

    public function test_fixed_expense_casts(): void
    {
        $expense = FixedExpense::factory()->create([
            'amount' => 1200.5,
            'due_day' => '10',
            'month' => 'July',
            'year' => '2026',
            'status' => 'paid',
            'active' => 1,
        ])->fresh();

        $this->assertSame('1200.50', $expense->amount);
        $this->assertSame(10, $expense->due_day);
        $this->assertSame(DueMonthly::from('July'), $expense->month);
        $this->assertSame(2026, $expense->year);
        $this->assertSame(ExpenseStatus::Paid, $expense->status);
        $this->assertTrue($expense->active);
    }

    public function test_variable_expense_casts(): void
    {
        $expense = VariableExpense::factory()->create([
            'amount' => 99.9,
            'installments' => '3',
            'current_installment' => '2',
            'month' => 'August',
            'year' => '2026',
            'status' => 'overdue',
        ])->fresh();

        $this->assertSame('99.90', $expense->amount);
        $this->assertSame(3, $expense->installments);
        $this->assertSame(2, $expense->current_installment);
        $this->assertSame(DueMonthly::from('August'), $expense->month);
        $this->assertSame(2026, $expense->year);
        $this->assertSame(ExpenseStatus::Overdue, $expense->status);
    }

    public function test_template_and_budget_casts(): void
    {
        $template = FixedExpenseTemplate::factory()->create(['amount' => 50, 'active' => 0])->fresh();
        $budget = MonthlyBudget::factory()->create(['budget_amount' => 5000, 'month' => 'May', 'year' => '2026'])->fresh();

        $this->assertSame('50.00', $template->amount);
        $this->assertFalse($template->active);
        $this->assertSame(ExpenseStatus::Pending, $template->status);
        $this->assertSame('5000.00', $budget->budget_amount);
        $this->assertSame(DueMonthly::from('May'), $budget->month);
        $this->assertSame(2026, $budget->year);
    }
}
