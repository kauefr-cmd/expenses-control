<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class DueDateColumnTest extends TestCase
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
     * Dia do vencimento, status, cor e descrição esperados, com hoje = 20/05/2026.
     *
     * @return array<string, array{int, ExpenseStatus, ?string, ?string}>
     */
    private static function cases(): array
    {
        return [
            'atrasada há 10 dias' => [10, ExpenseStatus::Pending, 'danger', 'Atrasada há 10 dias'],
            'atrasada há 1 dia' => [19, ExpenseStatus::Pending, 'danger', 'Atrasada há 1 dia'],
            'vence hoje' => [20, ExpenseStatus::Pending, 'warning', 'Vence hoje'],
            'vence amanhã' => [21, ExpenseStatus::Pending, 'warning', 'Vence amanhã'],
            'vence em 3 dias' => [23, ExpenseStatus::Pending, 'warning', 'Vence em 3 dias'],
            'vence em 4 dias' => [24, ExpenseStatus::Pending, null, null],
            'paga e vencida' => [5, ExpenseStatus::Paid, null, null],
            'marcada como atrasada' => [12, ExpenseStatus::Overdue, 'danger', 'Atrasada há 8 dias'],
        ];
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_due_date_shows_the_full_date_with_its_urgency(string $page, string $model): void
    {
        $expenses = [];

        foreach (self::cases() as $name => [$dueDay, $status]) {
            $expenses[$name] = $model::factory()
                ->forPeriod(DueMonthly::May, 2026)
                ->withStatus($status)
                ->create(['due_day' => $dueDay]);
        }

        $component = Livewire::test($page);

        foreach (self::cases() as $name => [$dueDay, , $color, $description]) {
            $expense = $expenses[$name];

            $component->assertTableColumnFormattedStateSet('due_day', sprintf('%02d/05/2026', $dueDay), $expense);

            $component->assertTableColumnExists(
                'due_day',
                fn (TextColumn $column): bool => $column->getColor($column->getState()) === $color,
                $expense,
            );

            if ($description !== null) {
                $component->assertTableColumnHasDescription('due_day', $description, $expense);
            } else {
                $component->assertTableColumnExists(
                    'due_day',
                    fn (TextColumn $column): bool => blank($column->getDescriptionBelow()),
                    $expense,
                );
            }
        }
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     */
    #[DataProvider('lists')]
    public function test_due_day_missing_from_the_month_shows_the_last_day(string $page, string $model): void
    {
        $expense = $model::factory()
            ->forPeriod(DueMonthly::April, 2026)
            ->withStatus(ExpenseStatus::Paid)
            ->create(['due_day' => 31]);

        Livewire::test($page)
            ->filterTable('month', 'April')
            ->assertTableColumnFormattedStateSet('due_day', '30/04/2026', $expense);
    }
}
