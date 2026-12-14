<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

/**
 * Garante que cada página dos resources renderiza com dados reais.
 */
class PanelSmokeTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    private DueMonthly $currentMonth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();

        $this->currentMonth = DueMonthly::from(now()->format('F'));
    }

    public function test_category_pages_render(): void
    {
        $category = Category::factory()->create(['name' => 'Moradia']);

        $this->get(CategoryResource::getUrl('index'))->assertOk()->assertSee('Moradia');
        $this->get(CategoryResource::getUrl('create'))->assertOk();
        $this->get(CategoryResource::getUrl('edit', ['record' => $category]))->assertOk();
    }

    public function test_fixed_expense_template_pages_render(): void
    {
        $template = FixedExpenseTemplate::factory()->create(['name' => 'Aluguel']);

        $this->get(FixedExpenseTemplateResource::getUrl('index'))->assertOk()->assertSee('Aluguel');
        $this->get(FixedExpenseTemplateResource::getUrl('create'))->assertOk();
        $this->get(FixedExpenseTemplateResource::getUrl('edit', ['record' => $template]))->assertOk();
    }

    public function test_fixed_expense_pages_render(): void
    {
        $expense = FixedExpense::factory()
            ->forPeriod($this->currentMonth, now()->year)
            ->create(['name' => 'Internet']);

        $this->get(FixedExpenseResource::getUrl('index'))->assertOk()->assertSee('Internet');
        $this->get(FixedExpenseResource::getUrl('edit', ['record' => $expense]))->assertOk();
    }

    public function test_variable_expense_pages_render(): void
    {
        $expense = VariableExpense::factory()
            ->forPeriod($this->currentMonth, now()->year)
            ->create(['name' => 'Mercado']);

        $this->get(VariableExpenseResource::getUrl('index'))->assertOk()->assertSee('Mercado');
        $this->get(VariableExpenseResource::getUrl('create'))->assertOk();
        $this->get(VariableExpenseResource::getUrl('edit', ['record' => $expense]))->assertOk();
    }

    public function test_monthly_budget_pages_render(): void
    {
        $budget = MonthlyBudget::factory()
            ->forPeriod($this->currentMonth, now()->year)
            ->create();

        $this->get(MonthlyBudgetResource::getUrl('index'))->assertOk()->assertSee($this->currentMonth->getLabel());
        $this->get(MonthlyBudgetResource::getUrl('create'))->assertOk();
        $this->get(MonthlyBudgetResource::getUrl('edit', ['record' => $budget]))->assertOk();
    }
}
