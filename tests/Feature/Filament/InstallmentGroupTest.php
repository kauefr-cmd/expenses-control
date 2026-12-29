<?php

namespace Tests\Feature\Filament;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\EditVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\Category;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class InstallmentGroupTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));

        $this->actingAsPanelUser();
    }

    private function purchase(string $name, int $installments): VariableExpense
    {
        return app(CreateVariableExpenseInstallments::class)->handle([
            'name' => $name,
            'amount' => 300,
            'category_id' => Category::factory()->create()->id,
            'due_day' => 25,
            'month' => DueMonthly::May,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => $installments,
        ]);
    }

    public function test_the_apply_toggle_only_shows_up_when_editing_an_installment(): void
    {
        $single = $this->purchase('Mercado', 1);
        $installment = $this->purchase('Notebook', 3);

        Livewire::test(EditVariableExpense::class, ['record' => $single->getRouteKey()])
            ->assertFormFieldHidden('apply_to_other_installments');

        Livewire::test(EditVariableExpense::class, ['record' => $installment->getRouteKey()])
            ->assertFormFieldVisible('apply_to_other_installments')
            ->assertSee('Aplicar também às outras 2 parcelas desta compra')
            ->assertFormSet(['apply_to_other_installments' => false]);
    }

    public function test_saving_with_the_toggle_applies_the_changes_to_every_installment(): void
    {
        $first = $this->purchase('Notebook', 3);

        Livewire::test(EditVariableExpense::class, ['record' => $first->getRouteKey()])
            ->fillForm(['name' => 'Notebook Dell', 'amount' => 320, 'apply_to_other_installments' => true])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Salvo, também nas outras 2 parcelas');

        $this->assertSame(['Notebook Dell'], $first->installmentGroup()->distinct()->pluck('name')->all());
        $this->assertSame(['320.00'], $first->installmentGroup()->distinct()->pluck('amount')->all());
    }

    public function test_saving_without_the_toggle_only_changes_this_installment(): void
    {
        $first = $this->purchase('Notebook', 3);

        Livewire::test(EditVariableExpense::class, ['record' => $first->getRouteKey()])
            ->fillForm(['name' => 'Notebook Dell'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified(__('filament-panels::resources/pages/edit-record.notifications.saved.title'));

        $this->assertSame(
            ['Notebook Dell', 'Notebook', 'Notebook'],
            $first->installmentGroup()->orderBy('current_installment')->pluck('name')->all(),
        );
    }

    public function test_the_delete_purchase_action_only_shows_up_for_installments(): void
    {
        $single = $this->purchase('Mercado', 1);
        $installment = $this->purchase('Notebook', 3);

        Livewire::test(ListVariableExpenses::class)
            ->assertActionHidden(TestAction::make('delete_installment_group')->table($single))
            ->assertActionHasLabel(TestAction::make('delete')->table($single), 'Excluir')
            ->assertActionVisible(TestAction::make('delete_installment_group')->table($installment))
            ->assertActionHasLabel(TestAction::make('delete_installment_group')->table($installment), 'Excluir compra')
            ->assertActionHasIcon(TestAction::make('delete_installment_group')->table($installment), Heroicon::OutlinedArchiveBoxXMark)
            ->assertActionHasLabel(TestAction::make('delete')->table($installment), 'Excluir parcela');
    }

    public function test_deleting_the_purchase_removes_every_installment_and_nothing_else(): void
    {
        $notebook = $this->purchase('Notebook', 3);
        $notebook->installmentGroup()->where('current_installment', 1)->sole()->update(['status' => ExpenseStatus::Paid]);
        $phone = $this->purchase('Celular', 2);

        Livewire::test(ListVariableExpenses::class)
            ->mountAction(TestAction::make('delete_installment_group')->table($notebook))
            ->assertMountedActionModalSee('As 3 parcelas desta compra serão excluídas, inclusive as já pagas.')
            ->callMountedAction()
            ->assertNotified('Compra excluída: 3 parcelas');

        $this->assertSame(0, VariableExpense::query()->where('installment_group_id', $notebook->id)->count());
        $this->assertSame(2, $phone->installmentGroup()->count());
    }

    public function test_deleting_one_installment_keeps_the_others(): void
    {
        $first = $this->purchase('Notebook', 3);

        Livewire::test(ListVariableExpenses::class)
            ->callAction(TestAction::make('delete')->table($first));

        $this->assertSame([2, 3], VariableExpense::query()->orderBy('current_installment')->pluck('current_installment')->all());
    }

    public function test_the_edit_page_can_delete_the_whole_purchase_and_goes_back_to_the_list(): void
    {
        $first = $this->purchase('Notebook', 3);
        $second = $first->installmentGroup()->where('current_installment', 2)->sole();

        Livewire::test(EditVariableExpense::class, ['record' => $second->getRouteKey()])
            ->assertActionHasLabel('delete', 'Excluir parcela')
            ->callAction('delete_installment_group')
            ->assertNotified('Compra excluída: 3 parcelas')
            ->assertRedirect(VariableExpenseResource::getUrl('index'));

        $this->assertSame(0, VariableExpense::query()->count());
    }
}
