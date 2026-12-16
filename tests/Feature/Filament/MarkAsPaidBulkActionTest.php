<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class MarkAsPaidBulkActionTest extends TestCase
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
     */
    private function expense(string $model, ExpenseStatus $status): Model
    {
        return $model::factory()
            ->forPeriod(DueMonthly::May, 2026)
            ->withStatus($status)
            ->create(['due_day' => $status === ExpenseStatus::Overdue ? 10 : 25]);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_marks_only_the_selected_expenses_as_paid(string $page, string $model): void
    {
        $pending = $this->expense($model, ExpenseStatus::Pending);
        $overdue = $this->expense($model, ExpenseStatus::Overdue);
        $alreadyPaid = $this->expense($model, ExpenseStatus::Paid);
        $notSelected = $this->expense($model, ExpenseStatus::Pending);

        Livewire::test($page)
            ->selectTableRecords([$pending, $overdue, $alreadyPaid])
            ->callAction(TestAction::make('mark_as_paid')->table()->bulk())
            ->assertNotified('2 contas marcadas como pagas');

        $this->assertSame(ExpenseStatus::Paid, $pending->fresh()->status);
        $this->assertSame(ExpenseStatus::Paid, $overdue->fresh()->status);
        $this->assertSame(ExpenseStatus::Paid, $alreadyPaid->fresh()->status);
        $this->assertSame(ExpenseStatus::Pending, $notSelected->fresh()->status);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_marking_one_expense_uses_the_singular(string $page, string $model): void
    {
        $pending = $this->expense($model, ExpenseStatus::Pending);

        Livewire::test($page)
            ->selectTableRecords([$pending])
            ->callAction(TestAction::make('mark_as_paid')->table()->bulk())
            ->assertNotified('1 conta marcada como paga');

        $this->assertSame(ExpenseStatus::Paid, $pending->fresh()->status);
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_warns_when_every_selected_expense_was_already_paid(string $page, string $model): void
    {
        $paid = $this->expense($model, ExpenseStatus::Paid);

        Livewire::test($page)
            ->selectTableRecords([$paid])
            ->callAction(TestAction::make('mark_as_paid')->table()->bulk())
            ->assertNotified('As contas selecionadas já estavam pagas');
    }

    /**
     * @param  class-string  $page
     */
    #[DataProvider('lists')]
    public function test_bulk_action_is_shown_with_label_and_confirmation(string $page): void
    {
        Livewire::test($page)
            ->assertActionExists(TestAction::make('mark_as_paid')->table()->bulk())
            ->assertActionHasLabel(TestAction::make('mark_as_paid')->table()->bulk(), 'Marcar como pagas');
    }
}
