<?php

namespace Tests\Feature\Filament;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\EditFixedExpense;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\CreateVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\EditVariableExpense;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\User;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsPanelUser;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use ActsAsPanelUser;
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));
        Storage::fake('local');

        $this->user = $this->actingAsPanelUser();
    }

    /**
     * @return array<string, array{class-string, class-string, class-string<Model>}>
     */
    public static function pages(): array
    {
        return [
            'contas fixas' => [ListFixedExpenses::class, EditFixedExpense::class, FixedExpense::class],
            'contas variáveis' => [ListVariableExpenses::class, EditVariableExpense::class, VariableExpense::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function expense(string $model, ?string $receipt = null, ?User $owner = null): Model
    {
        $owner ??= $this->user;
        $path = $receipt === null ? null : "receipts/{$owner->id}/{$receipt}";

        if ($path !== null) {
            Storage::disk('local')->put($path, 'conteúdo do comprovante');
        }

        return $model::factory()
            ->forPeriod(DueMonthly::May, 2026)
            ->create(['user_id' => $owner->id, 'receipt_path' => $path]);
    }

    private function pdf(string $name = 'recibo.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    #[DataProvider('pages')]
    public function test_the_list_button_attaches_replaces_and_removes_the_receipt(string $list, string $edit, string $model): void
    {
        $expense = $this->expense($model);
        $action = TestAction::make('receipt')->table($expense);

        Livewire::test($list)
            ->assertActionHasLabel($action, 'Anexar comprovante')
            ->callAction($action, data: ['receipt_path' => $this->pdf()])
            ->assertHasNoActionErrors()
            ->assertNotified('Comprovante salvo')
            ->assertActionHasLabel($action, 'Ver comprovante');

        $first = $expense->fresh()->receipt_path;
        $this->assertMatchesRegularExpression("#^receipts/{$this->user->id}/[0-9A-Z]{26}\.pdf$#i", $first);
        Storage::disk('local')->assertExists($first);

        Livewire::test($list)
            ->mountAction($action)
            ->fillForm(['receipt_path' => []])
            ->fillForm(['receipt_path' => [UploadedFile::fake()->image('foto.jpeg')]])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $second = $expense->fresh()->receipt_path;
        $this->assertStringEndsWith('.jpg', $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        Livewire::test($list)
            ->callAction($action, data: ['receipt_path' => null])
            ->assertNotified('Comprovante removido');

        $this->assertNull($expense->fresh()->receipt_path);
        Storage::disk('local')->assertMissing($second);
    }

    #[DataProvider('pages')]
    public function test_the_form_attaches_a_receipt_and_keeps_it_on_later_saves(string $list, string $edit, string $model): void
    {
        $expense = $this->expense($model);

        Livewire::test($edit, ['record' => $expense->getRouteKey()])
            ->fillForm(['receipt_path' => $this->pdf()])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = $expense->fresh()->receipt_path;
        Storage::disk('local')->assertExists($path);

        Livewire::test($edit, ['record' => $expense->getRouteKey()])
            ->fillForm(['amount' => 99, 'status' => ExpenseStatus::Pending->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($path, $expense->fresh()->receipt_path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_a_new_purchase_keeps_the_receipt_only_on_the_first_installment(): void
    {
        Livewire::test(CreateVariableExpense::class)
            ->fillForm([
                'name' => 'Notebook',
                'amount' => 350,
                'category_id' => Category::factory()->create()->id,
                'due_day' => 25,
                'month' => DueMonthly::May->value,
                'year' => 2026,
                'status' => ExpenseStatus::Pending->value,
                'installments' => 3,
                'receipt_path' => $this->pdf(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(
            [true, false, false],
            VariableExpense::query()->orderBy('current_installment')->get()->map->hasReceipt()->all(),
        );
        $this->assertCount(1, Storage::disk('local')->allFiles('receipts'));
    }

    #[DataProvider('pages')]
    public function test_only_images_and_pdfs_up_to_the_limit_are_accepted(string $list, string $edit, string $model): void
    {
        $expense = $this->expense($model);

        foreach ([
            UploadedFile::fake()->create('pagina.html', 10, 'text/html'),
            UploadedFile::fake()->create('imagem.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf'),
        ] as $file) {
            Livewire::test($list)
                ->callAction(TestAction::make('receipt')->table($expense), data: ['receipt_path' => $file])
                ->assertHasActionErrors(['receipt_path']);
        }

        $this->assertNull($expense->fresh()->receipt_path);
    }

    public function test_the_stored_extension_comes_from_the_content_not_from_the_name(): void
    {
        $expense = $this->expense(VariableExpense::class);

        Livewire::test(ListVariableExpenses::class)
            ->callAction(TestAction::make('receipt')->table($expense), data: ['receipt_path' => $this->pdf('recibo.html')]);

        $this->assertStringEndsWith('.pdf', (string) $expense->fresh()->receipt_path);
    }

    #[DataProvider('pages')]
    public function test_the_path_of_another_users_receipt_is_refused(string $list, string $edit, string $model): void
    {
        $theirs = $this->expense($model, 'deles.pdf', User::factory()->create());
        $mine = $this->expense($model);

        Livewire::test($list)
            ->callAction(TestAction::make('receipt')->table($mine), data: ['receipt_path' => [$theirs->receipt_path]])
            ->assertHasActionErrors(['receipt_path']);

        Livewire::test($edit, ['record' => $mine->getRouteKey()])
            ->fillForm(['receipt_path' => [$theirs->receipt_path]])
            ->call('save')
            ->assertHasFormErrors(['receipt_path']);

        $this->assertNull($mine->fresh()->receipt_path);
        Storage::disk('local')->assertExists($theirs->receipt_path);
    }

    #[DataProvider('pages')]
    public function test_only_the_owner_opens_the_receipt(string $list, string $edit, string $model): void
    {
        $url = $this->expense($model, 'meu.pdf')->receiptUrl();

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent('conteúdo do comprovante');

        $this->get($this->expense($model)->receiptUrl())->assertNotFound();

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect('/expenses/login');
    }

    #[DataProvider('pages')]
    public function test_deleting_the_expense_deletes_the_file(string $list, string $edit, string $model): void
    {
        $single = $this->expense($model, 'uma.pdf');
        $bulk = $this->expense($model, 'em-massa.pdf');

        Livewire::test($list)
            ->callAction(TestAction::make('delete')->table($single))
            ->selectTableRecords([$bulk->getKey()])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertSame(0, $model::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('receipts'));
    }

    public function test_deleting_the_purchase_deletes_the_file_of_every_installment(): void
    {
        $first = $this->expense(VariableExpense::class, 'p1.pdf');
        $second = $this->expense(VariableExpense::class, 'p2.pdf');
        VariableExpense::query()->update(['installments' => 2, 'installment_group_id' => $first->id]);

        Livewire::test(ListVariableExpenses::class)
            ->callAction(TestAction::make('delete_installment_group')->table($second->fresh()))
            ->assertNotified('Compra excluída: 2 parcelas');

        $this->assertSame([], Storage::disk('local')->allFiles('receipts'));
    }

    #[DataProvider('pages')]
    public function test_going_back_to_pending_keeps_the_receipt(string $list, string $edit, string $model): void
    {
        $expense = $this->expense($model, 'pago.pdf');
        $expense->update(['status' => ExpenseStatus::Paid]);
        $expense->update(['status' => ExpenseStatus::Pending]);

        $this->assertTrue($expense->fresh()->hasReceipt());
        Storage::disk('local')->assertExists($expense->receipt_path);
    }
}
