<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InUseTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_without_expenses_is_not_in_use(): void
    {
        $category = Category::factory()->create();

        FixedExpense::factory()->create();
        VariableExpense::factory()->create();

        $this->assertFalse($category->isInUse());
    }

    public function test_category_with_a_fixed_expense_template_is_in_use(): void
    {
        $category = Category::factory()->create();

        FixedExpenseTemplate::factory()->for($category)->create();

        $this->assertTrue($category->isInUse());
    }

    public function test_category_with_a_fixed_expense_is_in_use(): void
    {
        $category = Category::factory()->create();

        FixedExpense::factory()->for($category)->create();

        $this->assertTrue($category->isInUse());
    }

    public function test_category_with_a_variable_expense_is_in_use(): void
    {
        $category = Category::factory()->create();

        VariableExpense::factory()->for($category)->create();

        $this->assertTrue($category->isInUse());
    }

    public function test_template_that_never_generated_expenses_is_not_in_use(): void
    {
        $template = FixedExpenseTemplate::factory()->create();

        FixedExpense::factory()->create();

        $this->assertFalse($template->isInUse());
    }

    public function test_template_that_generated_an_expense_is_in_use(): void
    {
        $template = FixedExpenseTemplate::factory()->create();

        FixedExpense::factory()->for($template, 'template')->create();

        $this->assertTrue($template->isInUse());
    }
}
