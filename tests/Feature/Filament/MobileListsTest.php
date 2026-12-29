<?php

namespace Tests\Feature\Filament;

use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use Filament\Tables\Columns\Column;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class MobileListsTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, array<string, ?string>}>
     */
    public static function tables(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, [
                'name' => null,
                'amount' => null,
                'category.name' => 'md',
                'due_day' => null,
                'paid_at' => 'md',
                'active' => 'lg',
                'month' => 'lg',
                'status' => 'md',
            ]],
            'contas variáveis' => [ListVariableExpenses::class, [
                'name' => null,
                'amount' => null,
                'category.name' => 'md',
                'due_day' => null,
                'paid_at' => 'md',
                'month' => 'lg',
                'status' => 'md',
                'current_installment' => 'md',
            ]],
            'gastos fixos' => [ListFixedExpenseTemplates::class, [
                'name' => null,
                'amount' => null,
                'category.name' => 'md',
                'due_day' => null,
                'active' => null,
                'status' => 'md',
            ]],
            'próximos vencimentos' => [UpcomingExpenses::class, [
                'due_date' => null,
                'name' => null,
                'category' => 'md',
                'amount' => null,
            ]],
        ];
    }

    /**
     * @param  class-string  $component
     * @param  array<string, ?string>  $visibleFrom
     */
    #[DataProvider('tables')]
    public function test_phones_show_only_the_columns_that_matter_most(string $component, array $visibleFrom): void
    {
        $livewire = Livewire::test($component);

        $this->assertSame(array_keys($visibleFrom), array_keys($livewire->instance()->getTable()->getColumns()));

        foreach ($visibleFrom as $name => $breakpoint) {
            $livewire->assertTableColumnExists(
                $name,
                fn (Column $column): bool => $column->getVisibleFrom() === $breakpoint,
            );
        }
    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function listsWithRowButtons(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, '/expenses/fixed-expenses'],
            'contas variáveis' => [ListVariableExpenses::class, '/expenses/variable-expenses'],
            'gastos fixos' => [ListFixedExpenseTemplates::class, '/expenses/fixed-expense-templates'],
        ];
    }

    /**
     * @param  class-string  $page
     */
    #[DataProvider('listsWithRowButtons')]
    public function test_lists_with_row_buttons_become_cards_with_icon_only_links_on_phones(string $page, string $url): void
    {
        $this->assertTrue(Livewire::test($page)->instance()->getTable()->isStackedOnMobile());

        $this->get($url)
            ->assertOk()
            ->assertSee('.fi-ta-row .fi-ta-actions .fi-link', escape: false)
            ->assertSee('.fi-ta-table-stacked-on-mobile .fi-ta-header-cell.md\:fi-visible', escape: false)
            ->assertSee('.fi-ta-table-stacked-on-mobile .fi-ta-header-cell.lg\:fi-visible', escape: false);
    }
}
