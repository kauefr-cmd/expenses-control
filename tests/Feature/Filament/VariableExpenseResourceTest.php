<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\CreateVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\Category;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
}
