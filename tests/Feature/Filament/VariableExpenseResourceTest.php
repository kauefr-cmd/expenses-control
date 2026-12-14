<?php

namespace Tests\Feature\Filament;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\CreateVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\EditVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\Category;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class VariableExpenseResourceTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 11, 5));

        $this->actingAsPanelUser();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'name' => 'Geladeira',
            'amount' => '480.90',
            'category_id' => Category::factory()->create()->id,
            'due_day' => 10,
            'description' => 'Loja do centro',
            'month' => DueMonthly::November->value,
            'year' => 2026,
            'status' => ExpenseStatus::Pending->value,
            'installments' => 1,
            ...$overrides,
        ];
    }

    public function test_creating_a_single_expense_redirects_to_the_list(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm($this->formData())
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(VariableExpenseResource::getUrl('index'));

        $expense = VariableExpense::sole();

        $this->assertSame('Geladeira', $expense->name);
        $this->assertSame('480.90', $expense->amount);
        $this->assertSame(DueMonthly::November, $expense->month);
        $this->assertSame(2026, $expense->year);
        $this->assertSame(1, $expense->installments);
        $this->assertSame($expense->id, $expense->installment_group_id);
    }

    public function test_creating_an_installment_plan_creates_one_expense_per_month(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm($this->formData(['installments' => 3]))
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(VariableExpenseResource::getUrl('index'));

        $installments = VariableExpense::query()->orderBy('current_installment')->get();

        $this->assertSame(
            ['November 2026 1/3', 'December 2026 2/3', 'January 2027 3/3'],
            $installments->map(fn (VariableExpense $expense): string => sprintf(
                '%s %d %d/%d',
                $expense->month->value,
                $expense->year,
                $expense->current_installment,
                $expense->installments,
            ))->all(),
        );
        $this->assertSame([$installments->first()->id], $installments->pluck('installment_group_id')->unique()->values()->all());
    }

    public function test_the_form_starts_in_the_current_period_with_one_pending_installment(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->assertSchemaStateSet([
                'month' => DueMonthly::November,
                'year' => 2026,
                'status' => ExpenseStatus::Pending,
                'installments' => 1,
            ]);
    }

    public function test_required_fields_are_validated(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm([
                'name' => null,
                'amount' => null,
                'category_id' => null,
                'due_day' => null,
                'month' => null,
                'year' => null,
                'status' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'required',
                'amount' => 'required',
                'category_id' => 'required',
                'due_day' => 'required',
                'month' => 'required',
                'year' => 'required',
                'status' => 'required',
            ]);

        $this->assertSame(0, VariableExpense::count());
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidInstallments(): array
    {
        return [
            'vazio' => [null, 'required'],
            'zero' => [0, 'min'],
            'acima de 60' => [61, 'max'],
            'decimal' => ['2.5', 'integer'],
        ];
    }

    #[DataProvider('invalidInstallments')]
    public function test_installments_are_validated_on_create(mixed $installments, string $rule): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm($this->formData(['installments' => $installments]))
            ->call('create')
            ->assertHasFormErrors(['installments' => $rule]);

        $this->assertSame(0, VariableExpense::count());
    }

    public function test_sixty_installments_are_accepted(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm($this->formData(['installments' => 60]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(60, VariableExpense::count());
    }

    public function test_installments_field_is_only_shown_when_creating(): void
    {
        $expense = VariableExpense::factory()->create();

        Livewire::test(CreateVariableExpense::class)
            ->assertFormFieldVisible('installments');

        Livewire::test(EditVariableExpense::class, ['record' => $expense->getRouteKey()])
            ->assertFormFieldHidden('installments');
    }

    public function test_editing_an_installment_keeps_the_installment_plan(): void
    {
        $first = app(CreateVariableExpenseInstallments::class)->handle([
            ...$this->formData(['installments' => 3]),
            'month' => DueMonthly::November,
            'status' => ExpenseStatus::Pending,
        ]);

        $second = VariableExpense::query()
            ->where('installment_group_id', $first->id)
            ->where('current_installment', 2)
            ->sole();

        Livewire::test(EditVariableExpense::class, ['record' => $second->getRouteKey()])
            ->fillForm([
                'name' => 'Geladeira (parcela renegociada)',
                'amount' => '500.00',
                'installments' => 10,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $second->refresh();

        $this->assertSame('Geladeira (parcela renegociada)', $second->name);
        $this->assertSame('500.00', $second->amount);
        $this->assertSame(3, $second->installments);
        $this->assertSame(2, $second->current_installment);
        $this->assertSame(3, VariableExpense::where('installment_group_id', $first->id)->count());
        $this->assertSame([3], VariableExpense::pluck('installments')->unique()->values()->all());
    }

    public function test_list_shows_the_installment_number_only_for_installment_plans(): void
    {
        $single = VariableExpense::factory()->forPeriod(DueMonthly::November, 2026)->create();
        $installment = VariableExpense::factory()->forPeriod(DueMonthly::November, 2026)->create([
            'installments' => 3,
            'current_installment' => 2,
        ]);

        Livewire::test(ListVariableExpenses::class)
            ->assertTableColumnFormattedStateSet('current_installment', '-', $single)
            ->assertTableColumnFormattedStateSet('current_installment', '2/3', $installment);
    }
}
