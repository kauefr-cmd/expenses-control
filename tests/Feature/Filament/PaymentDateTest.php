<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\EditFixedExpense;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\EditVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class PaymentDateTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string, class-string<Model>}>
     */
    public static function pages(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, EditFixedExpense::class, FixedExpense::class],
            'contas variáveis' => [ListVariableExpenses::class, EditVariableExpense::class, VariableExpense::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function expense(string $model, ExpenseStatus $status = ExpenseStatus::Pending, array $attributes = []): Model
    {
        return $model::factory()
            ->forPeriod(DueMonthly::May, 2026)
            ->withStatus($status)
            ->create(['due_day' => 25, ...$attributes]);
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_the_list_shows_when_each_expense_was_paid(string $listPage, string $editPage, string $model): void
    {
        $paid = $this->expense($model, ExpenseStatus::Paid, ['paid_at' => '2026-05-12']);
        $pending = $this->expense($model);

        Livewire::test($listPage)
            ->assertTableColumnFormattedStateSet('paid_at', '12/05/2026', $paid)
            ->assertTableColumnStateNotSet('paid_at', '12/05/2026', $pending);
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_the_status_button_records_and_clears_the_payment_date(string $listPage, string $editPage, string $model): void
    {
        $expense = $this->expense($model);

        $component = Livewire::test($listPage)
            ->callAction(TestAction::make('toggle_status')->table($expense));

        $this->assertSame('2026-05-20', $expense->fresh()->paid_at->toDateString());

        $component->callAction(TestAction::make('toggle_status')->table($expense));

        $this->assertNull($expense->fresh()->paid_at);
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_mark_as_paid_in_bulk_records_today_and_keeps_earlier_payments(string $listPage, string $editPage, string $model): void
    {
        $pending = $this->expense($model);
        $alreadyPaid = $this->expense($model, ExpenseStatus::Paid, ['paid_at' => '2026-05-02']);

        Livewire::test($listPage)
            ->selectTableRecords([$pending, $alreadyPaid])
            ->callAction(TestAction::make('mark_as_paid')->table()->bulk());

        $this->assertSame('2026-05-20', $pending->fresh()->paid_at->toDateString());
        $this->assertSame('2026-05-02', $alreadyPaid->fresh()->paid_at->toDateString());
    }

    public function test_paying_from_the_dashboard_records_today(): void
    {
        $expense = $this->expense(FixedExpense::class, attributes: ['due_day' => 22]);

        Livewire::test(UpcomingExpenses::class)
            ->callAction(TestAction::make('pay')->table(UpcomingExpenses::recordKey($expense)));

        $this->assertSame('2026-05-20', $expense->fresh()->paid_at->toDateString());
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_the_payment_date_field_follows_the_status_in_the_form(string $listPage, string $editPage, string $model): void
    {
        $expense = $this->expense($model);

        Livewire::test($editPage, ['record' => $expense->getRouteKey()])
            ->assertFormFieldHidden('paid_at')
            ->fillForm(['status' => ExpenseStatus::Paid->value])
            ->assertFormFieldVisible('paid_at')
            ->assertFormSet(['paid_at' => '2026-05-20'])
            ->fillForm(['paid_at' => '2026-05-15'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(ExpenseStatus::Paid, $expense->fresh()->status);
        $this->assertSame('2026-05-15', $expense->fresh()->paid_at->toDateString());

        Livewire::test($editPage, ['record' => $expense->getRouteKey()])
            ->assertFormSet(['paid_at' => '2026-05-15'])
            ->fillForm(['status' => ExpenseStatus::Pending->value])
            ->assertFormFieldHidden('paid_at')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($expense->fresh()->paid_at);
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_choosing_paid_in_the_form_saves_today_as_the_payment_date(string $listPage, string $editPage, string $model): void
    {
        $expense = $this->expense($model);

        Livewire::test($editPage, ['record' => $expense->getRouteKey()])
            ->fillForm(['status' => ExpenseStatus::Paid->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2026-05-20', $expense->fresh()->paid_at->toDateString());
    }

    /**
     * @param  class-string  $listPage
     * @param  class-string  $editPage
     * @param  class-string<Model>  $model
     */
    #[DataProvider('pages')]
    public function test_the_payment_date_cannot_be_in_the_future(string $listPage, string $editPage, string $model): void
    {
        $expense = $this->expense($model, ExpenseStatus::Paid, ['paid_at' => '2026-05-12']);

        Livewire::test($editPage, ['record' => $expense->getRouteKey()])
            ->fillForm(['paid_at' => '2026-05-21'])
            ->call('save')
            ->assertHasFormErrors(['paid_at']);

        $this->assertSame('2026-05-12', $expense->fresh()->paid_at->toDateString());
    }
}
