<?php

namespace Tests\Feature\Filament\Widgets;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Widgets\BudgetUsage;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class BudgetUsageTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    private function seedMay2026(float $salary): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => $salary]);

        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)->create(['amount' => 1500]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Pending)->create(['amount' => 900, 'due_day' => 25]);
        VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Overdue)->create(['amount' => 600, 'due_day' => 10]);
    }

    public function test_shows_how_much_of_the_salary_is_committed_by_status(): void
    {
        $this->seedMay2026(salary: 6000);

        Livewire::test(BudgetUsage::class)
            ->assertSuccessful()
            ->assertSeeInOrder([
                'Salário comprometido', 'Maio/2026',
                '50%', 'R$ 3.000,00 de R$ 6.000,00',
                'Pago: R$ 1.500,00',
                'Pendente: R$ 900,00',
                'Atrasado: R$ 600,00',
                'Livre: R$ 3.000,00',
            ])
            ->assertSeeHtmlInOrder([
                'aria-valuenow="50"',
                'width: 25%; background-color: var(--success-500)',
                'width: 15%; background-color: var(--warning-500)',
                'width: 10%; background-color: var(--danger-500)',
            ])
            ->assertDontSee('passam o salário');
    }

    public function test_when_expenses_exceed_the_salary_the_bar_is_full_and_shows_the_excess(): void
    {
        $this->seedMay2026(salary: 2000);

        Livewire::test(BudgetUsage::class)
            ->assertSeeInOrder([
                '150%', 'R$ 3.000,00 de R$ 2.000,00',
                'Os gastos passam o salário em R$ 1.000,00',
            ])
            ->assertSeeHtmlInOrder([
                'aria-valuenow="100"',
                'width: 50%; background-color: var(--success-500)',
                'width: 30%; background-color: var(--warning-500)',
                'width: 20%; background-color: var(--danger-500)',
            ])
            ->assertDontSee('Livre:');
    }

    public function test_without_a_salary_links_to_the_salary_form(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['amount' => 100]);

        Livewire::test(BudgetUsage::class)
            ->assertSee('Nenhum salário cadastrado para Maio/2026.')
            ->assertSee('Cadastrar salário')
            ->assertSeeHtml(MonthlyBudgetResource::getUrl('create'))
            ->assertDontSeeHtml('role="progressbar"');
    }

    public function test_follows_the_dashboard_period_filter(): void
    {
        $this->seedMay2026(salary: 6000);
        MonthlyBudget::factory()->forPeriod(DueMonthly::March, 2025)->create(['budget_amount' => 1000]);
        VariableExpense::factory()->forPeriod(DueMonthly::March, 2025)->create(['amount' => 250]);

        Livewire::test(BudgetUsage::class, ['pageFilters' => ['month' => 'March', 'year' => '2025']])
            ->assertSeeInOrder(['Março/2025', '25%', 'R$ 250,00 de R$ 1.000,00', 'Livre: R$ 750,00'])
            ->assertDontSee('R$ 6.000,00');
    }

    public function test_refreshes_every_five_seconds_like_the_stats(): void
    {
        Livewire::test(BudgetUsage::class)
            ->assertSeeHtml('wire:poll.5s');
    }
}
