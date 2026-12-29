<?php

namespace Tests\Feature\Filament;

use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\Category;
use App\Models\FixedExpenseTemplate;
use App\Models\VariableExpense;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\ReadsSpreadsheets;
use Tests\TestCase;

class ImportSpreadsheetTest extends TestCase
{
    use ActsAsPanelUser;
    use ReadsSpreadsheets;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->actingAsPanelUser();
    }

    private function csv(string ...$lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('contas.csv', implode("\n", $lines));
    }

    private function assertUploadedSpreadsheetWasDeleted(): void
    {
        $this->assertSame([], array_values(array_filter(
            FileUploadConfiguration::storage()->allFiles(),
            fn (string $path): bool => ! str_ends_with($path, '.json'),
        )));
    }

    public function test_variable_expenses_are_imported_from_the_list_page(): void
    {
        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => $this->csv(
                'Nome;Categoria;Valor;Vencimento;Parcela',
                'Mercado;Alimentação;450,90;25/05/2026;',
                'Notebook;Eletrônicos;350;15/05/2026;9/10',
            )])
            ->assertHasNoActionErrors()
            ->assertNotified('3 contas importadas e 2 categorias criadas');

        $this->assertSame(3, VariableExpense::query()->count());
        $this->assertUploadedSpreadsheetWasDeleted();
    }

    public function test_errors_are_listed_escaped_and_nothing_is_imported(): void
    {
        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => $this->csv(
                'Nome;Categoria;Valor;Vencimento',
                'Mercado;Alimentação;<b>caro</b>;25/05/2026',
            )])
            ->assertNotified(
                Notification::make()
                    ->danger()
                    ->title('Nada foi importado')
                    ->body('Linha 2, coluna Valor: &quot;&lt;b&gt;caro&lt;/b&gt;&quot; não é um valor em reais.')
                    ->persistent(),
            );

        $this->assertSame(0, VariableExpense::query()->count());
        $this->assertSame(0, Category::query()->count());
        $this->assertUploadedSpreadsheetWasDeleted();
    }

    public function test_existing_expenses_are_skipped_and_listed_unless_asked_otherwise(): void
    {
        $file = fn (): UploadedFile => $this->csv(
            'Nome;Categoria;Valor;Vencimento',
            '<b>Mercado</b>;Alimentação;450,90;25/05/2026',
        );

        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => $file()])
            ->assertNotified('1 conta importada e 1 categoria criada')
            ->callAction('import_spreadsheet', data: ['file' => $file()])
            ->assertNotified(
                Notification::make()
                    ->warning()
                    ->title('Nenhuma conta importada')
                    ->body('Já existia e não foi importado:<br>&lt;b&gt;Mercado&lt;/b&gt; (25/05/2026)')
                    ->persistent(),
            );

        $this->assertSame(1, VariableExpense::query()->count());

        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => $file(), 'import_duplicates' => true])
            ->assertNotified('1 conta importada');

        $this->assertSame(2, VariableExpense::query()->count());
    }

    public function test_only_the_first_errors_are_shown(): void
    {
        $rows = array_fill(0, 12, 'Luz;Casa;abc;25/05/2026');

        $shown = array_map(fn (int $line): string => "Linha {$line}, coluna Valor: &quot;abc&quot; não é um valor em reais.", range(2, 11));

        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => $this->csv('Nome;Categoria;Valor;Vencimento', ...$rows)])
            ->assertNotified(
                Notification::make()
                    ->danger()
                    ->title('Nada foi importado')
                    ->body(implode('<br>', [...$shown, 'E mais 2 erros.']))
                    ->persistent(),
            );
    }

    public function test_other_file_types_are_refused(): void
    {
        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => UploadedFile::fake()->createWithContent('contas.pdf', 'Nome;Categoria')])
            ->assertHasActionErrors(['file' => 'O arquivo precisa ser .xlsx ou .csv.']);

        $this->assertSame(0, VariableExpense::query()->count());
    }

    public function test_the_template_downloads_and_imports_as_is(): void
    {
        $component = Livewire::test(ListVariableExpenses::class)
            ->mountAction('import_spreadsheet')
            ->assertSchemaComponentExists('template', checkComponentUsing: fn (Callout $callout): bool => $callout->getHeading() === 'Baixe o modelo para ver o formato')
            ->callAction(TestAction::make('download_template')->schemaComponent('template'))
            ->assertFileDownloaded('modelo-contas-variaveis.xlsx');

        $content = base64_decode((string) data_get($component->effects, 'download.content'));

        $this->assertSame(['Modelo', 'Como preencher'], array_keys($this->readWorkbook($content)));
        $this->assertSame(
            ['Nome', 'Categoria', 'Valor', 'Vencimento', 'Status', 'Pago em', 'Parcela', 'Descrição'],
            $this->readSpreadsheet($content, 'xlsx')[0],
        );

        Livewire::test(ListVariableExpenses::class)
            ->callAction('import_spreadsheet', data: ['file' => UploadedFile::fake()->createWithContent('modelo.xlsx', $content)])
            ->assertNotified('9 contas importadas e 2 categorias criadas');
    }

    public function test_fixed_expense_templates_are_imported_with_a_hint_to_generate_the_month(): void
    {
        Livewire::test(ListFixedExpenseTemplates::class)
            ->callAction('import_spreadsheet', data: ['file' => $this->csv(
                'Nome;Categoria;Valor;Dia do vencimento;Ativo',
                'Aluguel;Moradia;1500;5;Sim',
            )])
            ->assertNotified(
                Notification::make()
                    ->success()
                    ->title('1 gasto fixo importado e 1 categoria criada')
                    ->body('Para criar as contas deste mês a partir deles, use "Gerar despesas do mês" no painel.'),
            );

        $this->assertSame('Aluguel', FixedExpenseTemplate::query()->sole()->name);

        Livewire::test(ListFixedExpenseTemplates::class)
            ->callAction(['import_spreadsheet', TestAction::make('download_template')->schemaComponent('template')])
            ->assertFileDownloaded('modelo-gastos-fixos.xlsx');
    }
}
