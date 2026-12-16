<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Pages\Dashboard;
use App\Filament\Expenses\Widgets\BudgetUsage;
use App\Filament\Expenses\Widgets\ExpensesByCategory;
use App\Filament\Expenses\Widgets\MonthlyEvolution;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    public function test_renders_with_the_generate_month_action(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSuccessful()
            ->assertActionVisible('generate_month')
            ->assertActionHasLabel('generate_month', 'Gerar despesas do mês');
    }

    public function test_widgets_are_in_order_from_the_summary_to_the_charts(): void
    {
        $this->assertSame(
            [StatsOverview::class, BudgetUsage::class, UpcomingExpenses::class, ExpensesByCategory::class, MonthlyEvolution::class],
            array_values(Filament::getCurrentPanel()->getWidgets()),
        );
    }

    public function test_expenses_generated_after_their_due_day_are_overdue_in_every_widget(): void
    {
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 5000]);
        FixedExpenseTemplate::factory()->create(['name' => 'Aluguel', 'amount' => 1200, 'due_day' => 10]);
        FixedExpenseTemplate::factory()->create(['name' => 'Spotify', 'amount' => 22, 'due_day' => 25]);

        Livewire::test(Dashboard::class)->callAction('generate_month');

        $rent = FixedExpense::query()->where('name', 'Aluguel')->sole();
        $this->assertSame(ExpenseStatus::Overdue, $rent->status);

        Livewire::test(UpcomingExpenses::class)
            ->assertTableColumnHasDescription('due_date', 'Atrasada há 10 dias', UpcomingExpenses::recordKey($rent));

        Livewire::test(BudgetUsage::class)
            ->assertSee('Pendente: R$ 22,00')
            ->assertSee('Atrasado: R$ 1.200,00');

        Livewire::test(StatsOverview::class)
            ->assertSeeInOrder(['Contas Pendentes', 'R$ 22,00', 'Contas Atrasadas', 'R$ 1.200,00']);
    }

    public function test_generate_month_explains_that_the_current_month_is_generated_automatically(): void
    {
        Livewire::test(Dashboard::class)
            ->mountAction('generate_month')
            ->assertMountedActionModalSee('As contas do mês atual são geradas automaticamente no dia 1º.');
    }

    public function test_generate_month_form_defaults_to_the_current_month_and_year(): void
    {
        Livewire::test(Dashboard::class)
            ->mountAction('generate_month')
            ->assertActionDataSet([
                'month' => DueMonthly::May,
                'year' => 2026,
            ]);
    }

    public function test_generate_month_with_the_defaults_creates_the_current_month_expenses(): void
    {
        FixedExpenseTemplate::factory()->count(2)->create();
        FixedExpenseTemplate::factory()->inactive()->create();

        Livewire::test(Dashboard::class)
            ->callAction('generate_month')
            ->assertHasNoActionErrors()
            ->assertNotified('2 despesas geradas');

        $this->assertSame(2, FixedExpense::forPeriod(DueMonthly::May, 2026)->count());
        $this->assertSame(2, FixedExpense::count());
    }

    public function test_generate_month_for_another_period(): void
    {
        FixedExpenseTemplate::factory()->create();

        Livewire::test(Dashboard::class)
            ->callAction('generate_month', data: [
                'month' => DueMonthly::January->value,
                'year' => 2027,
            ])
            ->assertHasNoActionErrors()
            ->assertNotified('1 despesa gerada');

        $this->assertSame(1, FixedExpense::forPeriod(DueMonthly::January, 2027)->count());
    }

    public function test_generate_month_twice_warns_that_the_month_was_already_generated(): void
    {
        FixedExpenseTemplate::factory()->create();

        $page = Livewire::test(Dashboard::class);

        $page->callAction('generate_month')->assertNotified('1 despesa gerada');

        $page->callAction('generate_month')
            ->assertNotified('Nenhuma despesa nova: o mês já estava gerado');

        $this->assertSame(1, FixedExpense::count());
    }

    /**
     * @return array<string, array{array<string, mixed>, array<int|string, string>}>
     */
    public static function invalidData(): array
    {
        return [
            'mês vazio' => [['month' => null], ['month' => 'required']],
            'mês inexistente' => [['month' => 'Smarch'], ['month']],
            'ano vazio' => [['year' => null], ['year' => 'required']],
            'ano decimal' => [['year' => '2026.5'], ['year' => 'integer']],
            'ano antes de 2000' => [['year' => 1999], ['year' => 'min']],
            'ano depois de 2100' => [['year' => 2101], ['year' => 'max']],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int|string, string>  $errors
     */
    #[DataProvider('invalidData')]
    public function test_generate_month_validates_the_period(array $data, array $errors): void
    {
        FixedExpenseTemplate::factory()->create();

        Livewire::test(Dashboard::class)
            ->callAction('generate_month', data: $data)
            ->assertHasActionErrors($errors);

        $this->assertSame(0, FixedExpense::count());
    }
}
