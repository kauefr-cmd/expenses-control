<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Pages\Dashboard;
use App\Filament\Expenses\Resources\Categories\Pages\CreateCategory;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\EditFixedExpense;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\CreateFixedExpenseTemplate;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\CreateMonthlyBudget;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\CreateVariableExpense;
use App\Filament\Expenses\Support\FormFields;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Filament\Forms\Components\Toggle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class FormValidationTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsPanelUser();
    }

    private function submit(string $page, array $data): Testable
    {
        if ($page === EditFixedExpense::class) {
            return Livewire::test($page, ['record' => FixedExpense::factory()->create()->getRouteKey()])
                ->fillForm($data)
                ->call('save');
        }

        return Livewire::test($page)
            ->fillForm($data)
            ->call('create');
    }

    public static function invalidValues(): array
    {
        $rules = [
            'name' => [
                'vazio' => [null, 'required'],
                'mais de 255 caracteres' => [str_repeat('a', 256), 'max'],
            ],
            'amount' => [
                'vazio' => [null, 'required'],
                'zero' => [0, 'min'],
                'negativo' => [-10, 'min'],
                'texto' => ['abc', 'numeric'],
                'acima do limite da coluna' => [100_000_000, 'max'],
            ],
            'due_day' => [
                'vazio' => [null, 'required'],
                'zero' => [0, 'min'],
                '32' => [32, 'max'],
                'decimal' => ['10.5', 'integer'],
            ],
            'year' => [
                'vazio' => [null, 'required'],
                'antes de 2000' => [1999, 'min'],
                'depois de 2100' => [2101, 'max'],
                'decimal' => ['2026.5', 'integer'],
            ],
            'budget_amount' => [
                'vazio' => [null, 'required'],
                'negativo' => [-1, 'min'],
                'texto' => ['abc', 'numeric'],
                'acima do limite da coluna' => [100_000_000, 'max'],
            ],
        ];

        $pages = [
            'categoria' => [CreateCategory::class, ['name']],
            'gasto fixo' => [CreateFixedExpenseTemplate::class, ['name', 'amount', 'due_day']],
            'conta fixa' => [EditFixedExpense::class, ['amount', 'due_day']],
            'salário' => [CreateMonthlyBudget::class, ['year', 'budget_amount']],
            'conta variável' => [CreateVariableExpense::class, ['name', 'amount', 'due_day', 'year']],
        ];

        $cases = [];

        foreach ($pages as $pageName => [$page, $fields]) {
            foreach ($fields as $field) {
                foreach ($rules[$field] as $caseName => [$value, $rule]) {
                    $cases["{$pageName}: {$field} {$caseName}"] = [$page, $field, $value, $rule];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('invalidValues')]
    public function test_rejects_invalid_values(string $page, string $field, mixed $value, string $rule): void
    {
        $this->submit($page, [$field => $value])
            ->assertHasFormErrors([$field => $rule]);
    }

    public function test_category_accepts_a_name_with_255_characters(): void
    {
        $this->submit(CreateCategory::class, ['name' => str_repeat('a', 255)])
            ->assertHasNoFormErrors();

        $this->assertSame(255, mb_strlen(Category::sole()->name));
    }

    public function test_fixed_expense_template_accepts_the_limits(): void
    {
        $this->submit(CreateFixedExpenseTemplate::class, [
            'name' => 'Internet',
            'amount' => '0.01',
            'category_id' => Category::factory()->create()->id,
            'due_day' => 31,
            'status' => ExpenseStatus::Pending->value,
            'active' => true,
        ])->assertHasNoFormErrors();

        $template = FixedExpenseTemplate::sole();

        $this->assertSame('0.01', $template->amount);
        $this->assertSame(31, $template->due_day);
    }

    public function test_fixed_expense_accepts_the_limits(): void
    {
        $this->submit(EditFixedExpense::class, [
            'amount' => FormFields::MAX_AMOUNT,
            'due_day' => 1,
        ])->assertHasNoFormErrors();

        $expense = FixedExpense::sole();

        $this->assertSame('99999999.99', $expense->amount);
        $this->assertSame(1, $expense->due_day);
    }

    public function test_monthly_budget_accepts_zero_and_the_year_limits(): void
    {
        foreach ([2000, 2100] as $year) {
            $this->submit(CreateMonthlyBudget::class, [
                'month' => DueMonthly::January->value,
                'year' => $year,
                'budget_amount' => 0,
            ])->assertHasNoFormErrors();
        }

        $this->assertSame([2000, 2100], MonthlyBudget::orderBy('year')->pluck('year')->all());
        $this->assertSame(['0.00'], MonthlyBudget::pluck('budget_amount')->unique()->values()->all());
    }

    public function test_monthly_budget_accepts_more_than_one_income_in_the_same_month(): void
    {
        foreach ([3000, 1500] as $amount) {
            $this->submit(CreateMonthlyBudget::class, [
                'month' => DueMonthly::May->value,
                'year' => 2026,
                'budget_amount' => $amount,
            ])->assertHasNoFormErrors();
        }

        $this->assertSame(2, MonthlyBudget::forPeriod(DueMonthly::May, 2026)->count());
    }

    public function test_variable_expense_accepts_the_limits(): void
    {
        $this->submit(CreateVariableExpense::class, [
            'name' => 'Farmácia',
            'amount' => '0.01',
            'category_id' => Category::factory()->create()->id,
            'due_day' => 31,
            'month' => DueMonthly::December->value,
            'year' => 2100,
            'status' => ExpenseStatus::Pending->value,
            'installments' => 1,
        ])->assertHasNoFormErrors();

        $expense = VariableExpense::sole();

        $this->assertSame('0.01', $expense->amount);
        $this->assertSame(31, $expense->due_day);
        $this->assertSame(2100, $expense->year);
    }

    public function test_dashboard_generate_month_uses_the_same_year_limits(): void
    {
        Livewire::test(Dashboard::class)
            ->callAction('generate_month', data: ['year' => 1999])
            ->assertHasActionErrors(['year' => 'min']);
    }

    public function test_fixed_expense_active_toggle_has_a_label(): void
    {
        Livewire::test(EditFixedExpense::class, ['record' => FixedExpense::factory()->create()->getRouteKey()])
            ->assertFormFieldExists('active', fn (Toggle $field): bool => $field->getLabel() === 'Ativo');
    }
}
