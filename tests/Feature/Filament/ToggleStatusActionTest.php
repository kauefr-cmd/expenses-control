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

class ToggleStatusActionTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string<Model>, ExpenseStatus, ExpenseStatus}>
     */
    public static function cases(): array
    {
        $pages = [
            'fixa' => [ListFixedExpenses::class, FixedExpense::class],
            'variável' => [ListVariableExpenses::class, VariableExpense::class],
        ];

        $transitions = [
            'pendente -> pago' => [ExpenseStatus::Pending, ExpenseStatus::Paid],
            'pago -> pendente' => [ExpenseStatus::Paid, ExpenseStatus::Pending],
            'atrasado -> pago' => [ExpenseStatus::Overdue, ExpenseStatus::Paid],
        ];

        $cases = [];

        foreach ($pages as $pageName => [$page, $model]) {
            foreach ($transitions as $transitionName => [$from, $to]) {
                $cases["{$pageName}: {$transitionName}"] = [$page, $model, $from, $to];
            }
        }

        return $cases;
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('cases')]
    public function test_button_shows_the_current_status_and_toggles_it(string $page, string $model, ExpenseStatus $from, ExpenseStatus $to): void
    {
        $expense = $model::factory()
            ->forPeriod(DueMonthly::current(), now()->year)
            ->withStatus($from)
            ->create();

        $action = TestAction::make('toggle_status')->table($expense);

        Livewire::test($page)
            ->assertActionHasLabel($action, $from->getLabel())
            ->assertActionHasColor($action, $from->getColor())
            ->assertActionHasIcon($action, $from->getIcon())
            ->callAction($action)
            ->assertHasNoActionErrors();

        $this->assertSame($to, $expense->fresh()->status);
    }
}
