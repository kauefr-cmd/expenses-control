<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class ExpenseListFiltersTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string<Model>}>
     */
    public static function lists(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, FixedExpense::class],
            'contas variáveis' => [ListVariableExpenses::class, VariableExpense::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function expense(string $model, array $attributes = []): Model
    {
        return $model::factory()->forPeriod(DueMonthly::May, 2026)->create($attributes);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_lists_are_sorted_by_due_day_then_name(string $page, string $model): void
    {
        $day20 = $this->expense($model, ['due_day' => 20, 'name' => 'Internet']);
        $day5Condo = $this->expense($model, ['due_day' => 5, 'name' => 'Condomínio']);
        $day5Rent = $this->expense($model, ['due_day' => 5, 'name' => 'Aluguel']);
        $day12 = $this->expense($model, ['due_day' => 12, 'name' => 'Celular']);

        Livewire::test($page)
            ->assertCanSeeTableRecords([$day5Rent, $day5Condo, $day12, $day20], inOrder: true);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_lists_can_be_filtered_by_status(string $page, string $model): void
    {
        $pending = $this->expense($model, ['status' => ExpenseStatus::Pending]);
        $overdue = $this->expense($model, ['status' => ExpenseStatus::Overdue]);
        $paid = $this->expense($model, ['status' => ExpenseStatus::Paid]);

        Livewire::test($page)
            ->filterTable('status', [ExpenseStatus::Pending->value, ExpenseStatus::Overdue->value])
            ->assertCanSeeTableRecords([$pending, $overdue])
            ->assertCanNotSeeTableRecords([$paid])
            ->filterTable('status', [ExpenseStatus::Paid->value])
            ->assertCanSeeTableRecords([$paid])
            ->assertCanNotSeeTableRecords([$pending, $overdue]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_lists_can_be_filtered_by_category(string $page, string $model): void
    {
        $housing = Category::factory()->create(['name' => 'Moradia']);
        $leisure = Category::factory()->create(['name' => 'Lazer']);
        $food = Category::factory()->create(['name' => 'Alimentação']);

        $rent = $this->expense($model, ['category_id' => $housing->id]);
        $cinema = $this->expense($model, ['category_id' => $leisure->id]);
        $market = $this->expense($model, ['category_id' => $food->id]);

        Livewire::test($page)
            ->filterTable('category', [$housing->id, $leisure->id])
            ->assertCanSeeTableRecords([$rent, $cinema])
            ->assertCanNotSeeTableRecords([$market]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_status_filter_keeps_the_period_filter_and_the_total(string $page, string $model): void
    {
        $this->expense($model, ['status' => ExpenseStatus::Pending, 'amount' => 100, 'due_day' => 25]);
        $this->expense($model, ['status' => ExpenseStatus::Paid, 'amount' => 30]);
        $model::factory()->forPeriod(DueMonthly::April, 2026)->create(['status' => ExpenseStatus::Pending, 'amount' => 999]);

        Livewire::test($page)
            ->filterTable('status', [ExpenseStatus::Pending->value])
            ->assertTableColumnSummarySet('amount', 'total', 100);
    }
}
