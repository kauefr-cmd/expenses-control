<?php

namespace Tests\Feature\Filament;

use App\Filament\Expenses\NavigationGroup;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use App\Filament\Expenses\Resources\FixedExpenses\FixedExpenseResource;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Resources\MonthlyBudgets\MonthlyBudgetResource;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use BackedEnum;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    /**
     * @var list<class-string>
     */
    private const RESOURCES = [
        FixedExpenseResource::class,
        VariableExpenseResource::class,
        MonthlyBudgetResource::class,
        FixedExpenseTemplateResource::class,
        CategoryResource::class,
    ];

    public function test_menu_groups_the_month_entries_before_the_records(): void
    {
        $this->actingAsPanelUser();

        $this->get('/expenses')
            ->assertOk()
            ->assertSeeInOrder([
                'Mês',
                'Contas fixas mensais',
                'Contas variáveis',
                'Salários',
                'Cadastros',
                'Gastos fixos',
                'Categorias',
            ]);
    }

    public function test_each_resource_belongs_to_its_group(): void
    {
        $this->assertSame(NavigationGroup::Month, FixedExpenseResource::getNavigationGroup());
        $this->assertSame(NavigationGroup::Month, VariableExpenseResource::getNavigationGroup());
        $this->assertSame(NavigationGroup::Month, MonthlyBudgetResource::getNavigationGroup());
        $this->assertSame(NavigationGroup::Records, FixedExpenseTemplateResource::getNavigationGroup());
        $this->assertSame(NavigationGroup::Records, CategoryResource::getNavigationGroup());
    }

    public function test_each_resource_has_its_own_icon(): void
    {
        $icons = array_map(fn (string $resource) => $resource::getNavigationIcon(), self::RESOURCES);

        $this->assertCount(count(self::RESOURCES), array_unique(array_map(
            fn ($icon): string => $icon instanceof BackedEnum ? $icon->value : (string) $icon,
            $icons,
        )));
    }

    public function test_labels_keep_the_portuguese_sentence_case(): void
    {
        $this->assertSame('Contas fixas mensais', FixedExpenseResource::getNavigationLabel());
        $this->assertSame('Contas variáveis', VariableExpenseResource::getNavigationLabel());
        $this->assertSame('Gastos fixos', FixedExpenseTemplateResource::getNavigationLabel());
        $this->assertSame('Conta variável', VariableExpenseResource::getTitleCaseModelLabel());
        $this->assertSame('Contas fixas mensais', FixedExpenseResource::getTitleCasePluralModelLabel());
    }

    public function test_panel_shows_the_application_name(): void
    {
        $this->assertSame('Finance Control', Filament::getPanel('expenses')->getBrandName());

        $this->get('/expenses/login')->assertSee('Finance Control');
    }
}
