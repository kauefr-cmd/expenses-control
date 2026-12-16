<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Pages\Dashboard;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use App\Filament\Expenses\Resources\Categories\Pages\ListCategories;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\EditFixedExpense;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\CreateFixedExpenseTemplate;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\CreateMonthlyBudget;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\ListMonthlyBudgets;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\CreateVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Filament\Expenses\Widgets\BudgetUsage;
use App\Filament\Expenses\Widgets\ExpensesByCategory;
use App\Filament\Expenses\Widgets\MonthlyEvolution;
use App\Filament\Expenses\Widgets\StatsOverview;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Models\Category;
use App\Models\Concerns\HasPeriod;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\User;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\ReadsChartData;
use Tests\TestCase;

class UserIsolationTest extends TestCase
{
    use ActsAsPanelUser;
    use ReadsChartData;
    use RefreshDatabase;

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->other = User::factory()->create();
        $this->user = $this->actingAsPanelUser();
    }

    public static function resources(): array
    {
        return [
            'categorias' => [Category::class, CategoryResource::class, ListCategories::class],
            'gastos fixos' => [FixedExpenseTemplate::class, FixedExpenseTemplateResource::class, ListFixedExpenseTemplates::class],
            'contas fixas' => [FixedExpense::class, FixedExpenseResource::class, ListFixedExpenses::class],
            'contas variáveis' => [VariableExpense::class, VariableExpenseResource::class, ListVariableExpenses::class],
            'salários' => [MonthlyBudget::class, MonthlyBudgetResource::class, ListMonthlyBudgets::class],
        ];
    }

    private function recordOf(string $model, User $owner): Model
    {
        $period = in_array(HasPeriod::class, class_uses_recursive($model), true)
            ? ['month' => DueMonthly::May, 'year' => 2026]
            : [];

        return $model::factory()->create(['user_id' => $owner->id, ...$period]);
    }

    #[DataProvider('resources')]
    public function test_lists_only_show_the_logged_in_user_records(string $model, string $resource, string $listPage): void
    {
        $mine = $this->recordOf($model, $this->user);
        $theirs = $this->recordOf($model, $this->other);

        Livewire::test($listPage)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    #[DataProvider('resources')]
    public function test_another_user_record_cannot_be_opened_by_its_url(string $model, string $resource, string $listPage): void
    {
        $mine = $this->recordOf($model, $this->user);
        $theirs = $this->recordOf($model, $this->other);

        $this->get($resource::getUrl('edit', ['record' => $mine]))->assertOk();
        $this->get($resource::getUrl('edit', ['record' => $theirs]))->assertNotFound();
    }

    public function test_another_user_category_is_rejected_in_the_forms(): void
    {
        $theirs = Category::factory()->create(['user_id' => $this->other->id]);
        $expense = FixedExpense::factory()->create();

        Livewire::test(CreateVariableExpense::class)
            ->fillForm([
                'name' => 'Mercado',
                'amount' => 100,
                'category_id' => $theirs->id,
                'due_day' => 10,
                'month' => DueMonthly::May->value,
                'year' => 2026,
                'status' => ExpenseStatus::Pending->value,
                'installments' => 1,
            ])
            ->call('create')
            ->assertHasFormErrors(['category_id']);

        Livewire::test(CreateFixedExpenseTemplate::class)
            ->fillForm([
                'name' => 'Aluguel',
                'amount' => 1500,
                'category_id' => $theirs->id,
                'due_day' => 10,
                'active' => true,
                'status' => ExpenseStatus::Pending->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['category_id']);

        Livewire::test(EditFixedExpense::class, ['record' => $expense->getRouteKey()])
            ->fillForm(['category_id' => $theirs->id])
            ->call('save')
            ->assertHasFormErrors(['category_id']);

        $this->assertSame(0, VariableExpense::query()->count());
        $this->assertNotSame($theirs->id, $expense->fresh()->category_id);
    }

    public function test_the_category_filter_only_offers_the_user_categories(): void
    {
        Category::factory()->create(['name' => 'Moradia']);
        Category::factory()->create(['user_id' => $this->other->id, 'name' => 'Viagem']);

        Livewire::test(ListFixedExpenses::class)
            ->assertSee('Moradia')
            ->assertDontSee('Viagem');
    }

    public function test_mark_as_paid_in_bulk_does_not_touch_another_user_expenses(): void
    {
        $theirs = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $this->other->id, 'due_day' => 25]);

        Livewire::test(ListFixedExpenses::class)
            ->selectTableRecords([$theirs->getKey()])
            ->callAction(TestAction::make('mark_as_paid')->table()->bulk());

        $this->assertSame(ExpenseStatus::Pending, FixedExpense::withoutGlobalScopes()->find($theirs->id)->status);
    }

    public function test_dashboard_widgets_only_count_the_user_data(): void
    {
        $mine = Category::factory()->create(['name' => 'Moradia']);
        $theirs = Category::factory()->create(['user_id' => $this->other->id, 'name' => 'Viagem']);

        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['budget_amount' => 5000]);
        MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $this->other->id, 'budget_amount' => 7000]);

        $myExpense = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)
            ->create(['category_id' => $mine->id, 'amount' => 1000, 'due_day' => 22]);
        $theirExpense = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)
            ->create(['user_id' => $this->other->id, 'category_id' => $theirs->id, 'amount' => 3000, 'due_day' => 22]);

        Livewire::test(StatsOverview::class)
            ->assertSee('R$ 5.000,00')
            ->assertSee('R$ 1.000,00')
            ->assertDontSee('R$ 7.000,00')
            ->assertDontSee('R$ 3.000,00');

        Livewire::test(BudgetUsage::class)
            ->assertSee('R$ 1.000,00 de R$ 5.000,00');

        Livewire::test(UpcomingExpenses::class)
            ->assertCanSeeTableRecords([UpcomingExpenses::recordKey($myExpense)])
            ->assertCanNotSeeTableRecords([UpcomingExpenses::recordKey($theirExpense)]);

        $byCategory = $this->chartData(Livewire::test(ExpensesByCategory::class));
        $this->assertSame(['Moradia'], $byCategory['labels']);
        $this->assertEquals([1000], $byCategory['datasets'][0]['data']);

        $evolution = $this->chartData(Livewire::test(MonthlyEvolution::class));
        $this->assertEquals(1000, $evolution['datasets'][0]['data'][4]);
    }

    public function test_generate_month_only_uses_the_user_fixed_expense_templates(): void
    {
        $mine = FixedExpenseTemplate::factory()->create();
        FixedExpenseTemplate::factory()->create(['user_id' => $this->other->id]);

        Livewire::test(Dashboard::class)
            ->callAction('generate_month', data: ['month' => DueMonthly::June->value, 'year' => 2026])
            ->assertNotified('1 despesa gerada');

        $generated = FixedExpense::withoutGlobalScopes()->sole();

        $this->assertSame($mine->id, $generated->fixed_expense_template_id);
        $this->assertSame($this->user->id, $generated->user_id);
    }

    public function test_a_new_record_created_in_the_panel_belongs_to_the_user(): void
    {
        Livewire::test(CreateMonthlyBudget::class)
            ->fillForm(['month' => DueMonthly::May->value, 'year' => 2026, 'budget_amount' => 5000])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($this->user->id, MonthlyBudget::withoutGlobalScopes()->sole()->user_id);
    }
}
