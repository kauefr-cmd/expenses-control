<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\EditFixedExpense;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Models\FixedExpense;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class FixedExpenseResourceTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    public function test_list_has_no_create_action(): void
    {
        Livewire::test(ListFixedExpenses::class)
            ->assertSuccessful()
            ->assertActionDoesNotExist('create');
    }

    public function test_resource_does_not_allow_creating_fixed_expenses(): void
    {
        $this->assertFalse(FixedExpenseResource::canCreate());
        $this->assertFalse(FixedExpenseResource::hasPage('create'));
    }

    public function test_lists_the_current_month_expenses(): void
    {
        $current = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create();
        $otherMonth = FixedExpense::factory()->forPeriod(DueMonthly::April, 2026)->create();

        Livewire::test(ListFixedExpenses::class)
            ->assertCanSeeTableRecords([$current])
            ->assertCanNotSeeTableRecords([$otherMonth]);
    }

    public function test_edits_a_fixed_expense_and_returns_to_the_list(): void
    {
        $expense = FixedExpense::factory()
            ->forPeriod(DueMonthly::May, 2026)
            ->create(['amount' => 100, 'due_day' => 5]);

        Livewire::test(EditFixedExpense::class, ['record' => $expense->getRouteKey()])
            ->fillForm([
                'amount' => '132.40',
                'due_day' => 12,
                'status' => ExpenseStatus::Paid->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(FixedExpenseResource::getUrl('index'));

        $expense->refresh();

        $this->assertSame('132.40', $expense->amount);
        $this->assertSame(12, $expense->due_day);
        $this->assertSame(ExpenseStatus::Paid, $expense->status);
        $this->assertSame(DueMonthly::May, $expense->month);
    }

    public function test_deletes_a_fixed_expense_from_the_list(): void
    {
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create();

        Livewire::test(ListFixedExpenses::class)
            ->callAction(TestAction::make('delete')->table($expense));

        $this->assertModelMissing($expense);
        $this->assertModelExists($expense->template);
    }
}
