<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use App\Filament\Expenses\Resources\Categories\Pages\EditCategory;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\EditMonthlyBudget;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class ResourceLabelsTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, string, string}>
     */
    public static function labels(): array
    {
        return [
            'categoria' => [CategoryResource::class, 'Categoria', 'Categorias'],
            'gasto fixo' => [FixedExpenseTemplateResource::class, 'Gasto fixo', 'Gastos fixos'],
            'conta fixa' => [FixedExpenseResource::class, 'Conta fixa mensal', 'Contas fixas mensais'],
            'conta variável' => [VariableExpenseResource::class, 'Conta variável', 'Contas variáveis'],
            'salário' => [MonthlyBudgetResource::class, 'Salário', 'Salários'],
        ];
    }

    /**
     * @param  class-string  $resource
     */
    #[DataProvider('labels')]
    public function test_resources_have_singular_and_plural_labels(string $resource, string $singular, string $plural): void
    {
        $this->assertSame($singular, $resource::getModelLabel());
        $this->assertSame($plural, $resource::getPluralModelLabel());
    }

    public function test_record_titles_use_the_record_name(): void
    {
        $category = Category::factory()->create(['name' => 'Saúde']);
        $template = FixedExpenseTemplate::factory()->create(['name' => 'Aluguel']);
        $fixed = FixedExpense::factory()->create(['name' => 'Condomínio']);
        $variable = VariableExpense::factory()->create(['name' => 'Farmácia']);

        $this->assertSame('Saúde', CategoryResource::getRecordTitle($category));
        $this->assertSame('Aluguel', FixedExpenseTemplateResource::getRecordTitle($template));
        $this->assertSame('Condomínio', FixedExpenseResource::getRecordTitle($fixed));
        $this->assertSame('Farmácia', VariableExpenseResource::getRecordTitle($variable));
    }

    public function test_monthly_budget_title_is_the_period(): void
    {
        $budget = MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create();

        $this->assertSame('Maio de 2026', MonthlyBudgetResource::getRecordTitle($budget));
    }

    public function test_edit_pages_show_the_record_title(): void
    {
        $category = Category::factory()->create(['name' => 'Saúde']);
        $budget = MonthlyBudget::factory()->forPeriod(DueMonthly::May, 2026)->create();

        $this->assertStringContainsString(
            'Saúde',
            Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])->instance()->getTitle(),
        );

        $this->assertStringContainsString(
            'Maio de 2026',
            Livewire::test(EditMonthlyBudget::class, ['record' => $budget->getRouteKey()])->instance()->getTitle(),
        );
    }

    public function test_global_search_finds_categories_by_name(): void
    {
        Category::factory()->create(['name' => 'Saúde']);
        Category::factory()->create(['name' => 'Lazer']);

        $results = CategoryResource::getGlobalSearchResults('Saú');

        $this->assertSame(['Saúde'], $results->map->title->all());
    }

    public function test_panel_global_search_finds_records_by_name(): void
    {
        Category::factory()->create(['name' => 'Moradia']);
        FixedExpenseTemplate::factory()->create(['name' => 'Aluguel da moradia']);
        Category::factory()->create(['name' => 'Lazer']);

        $results = Filament::getGlobalSearchProvider()->getResults('moradia');

        $titles = $results->getCategories()
            ->map(fn (iterable $categoryResults): array => collect($categoryResults)->map->title->all())
            ->all();

        $this->assertSame(['Moradia'], $titles['Categorias']);
        $this->assertSame(['Aluguel da moradia'], $titles['Gastos fixos']);
    }

    public function test_monthly_budgets_are_not_globally_searchable(): void
    {
        $this->assertFalse(MonthlyBudgetResource::canGloballySearch());
    }
}
