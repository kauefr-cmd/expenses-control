<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Widgets\UpcomingExpenses;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\VariableExpense;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class CategoryBadgeTest extends TestCase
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
     * @return array<string, array{class-string, class-string<Model>, array<string, mixed>}>
     */
    public static function lists(): array
    {
        $period = ['month' => DueMonthly::May, 'year' => 2026];

        return [
            'contas fixas' => [ListFixedExpenses::class, FixedExpense::class, $period],
            'contas variáveis' => [ListVariableExpenses::class, VariableExpense::class, $period],
            'gastos fixos' => [ListFixedExpenseTemplates::class, FixedExpenseTemplate::class, []],
        ];
    }

    /**
     * @param  class-string  $page
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('lists')]
    public function test_the_category_is_a_badge_in_its_own_color(string $page, string $model, array $attributes): void
    {
        $category = Category::factory()->create(['name' => 'Mercado', 'color' => '#10b981']);
        $record = $model::factory()->for($category)->create($attributes);

        Livewire::test($page)
            ->assertTableColumnStateSet('category.name', 'Mercado', $record)
            ->assertTableColumnExists(
                'category.name',
                fn (TextColumn $column): bool => $column->isBadge()
                    && $column->getColor($column->getState()) === Color::hex('#10b981'),
                $record,
            );
    }

    public function test_upcoming_expenses_show_the_category_in_its_own_color(): void
    {
        $category = Category::factory()->create(['name' => 'Moradia', 'color' => '#3b82f6']);
        $expense = FixedExpense::factory()->for($category)->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 22]);

        Livewire::test(UpcomingExpenses::class)
            ->assertTableColumnStateSet('category', 'Moradia', UpcomingExpenses::recordKey($expense))
            ->assertTableColumnExists(
                'category',
                fn (TextColumn $column): bool => $column->isBadge()
                    && $column->getColor($column->getState()) === Color::hex('#3b82f6'),
                UpcomingExpenses::recordKey($expense),
            );
    }
}
