<?php

namespace Tests\Feature\Filament;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Resources\FixedExpenses\Pages\ListFixedExpenses;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\VariableExpenses\Pages\ListVariableExpenses;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use App\Spreadsheets\SpreadsheetFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\ActsAsPanelUser;
use Tests\Concerns\ReadsSpreadsheets;
use Tests\TestCase;

class ExportSpreadsheetTest extends TestCase
{
    use ActsAsPanelUser;
    use ReadsSpreadsheets;
    use RefreshDatabase;

    private Category $housing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->actingAsPanelUser();

        $this->housing = Category::factory()->create(['name' => 'Moradia']);
    }

    /**
     * @return list<list<mixed>>
     */
    private function downloaded(Testable $component, string $fileName): array
    {
        $component->assertFileDownloaded($fileName);

        $content = base64_decode((string) data_get($component->effects, 'download.content'));

        return $this->readSpreadsheet($content, pathinfo($fileName, PATHINFO_EXTENSION));
    }

    public function test_fixed_expenses_export_the_filtered_month_as_csv(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)
            ->create(['name' => 'Aluguel', 'amount' => 1500, 'due_day' => 10, 'category_id' => $this->housing->id, 'paid_at' => '2026-05-09']);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)
            ->create(['name' => 'Internet', 'amount' => 119.9, 'due_day' => 25, 'category_id' => $this->housing->id]);
        FixedExpense::factory()->forPeriod(DueMonthly::April, 2026)->create(['name' => 'Abril']);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['name' => 'De outra pessoa', 'user_id' => User::factory()->create()->id]);

        $component = Livewire::test(ListFixedExpenses::class)
            ->callAction('export_spreadsheet', data: ['format' => 'csv']);

        $this->assertSame([
            ['Nome', 'Categoria', 'Valor', 'Vencimento', 'Status', 'Pago em'],
            ['Aluguel', 'Moradia', '1500,00', '10/05/2026', 'Pago', '09/05/2026'],
            ['Internet', 'Moradia', '119,90', '25/05/2026', 'Pendente', ''],
        ], $this->downloaded($component, 'contas-fixas-2026-05-20.csv'));
    }

    public function test_the_export_follows_the_status_filter(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)->create(['name' => 'Aluguel', 'due_day' => 10]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['name' => 'Internet', 'due_day' => 25]);

        $component = Livewire::test(ListFixedExpenses::class)
            ->filterTable('status', [ExpenseStatus::Pending->value])
            ->callAction('export_spreadsheet', data: ['format' => 'csv']);

        $this->assertSame(['Internet'], array_column(array_slice($this->downloaded($component, 'contas-fixas-2026-05-20.csv'), 1), 0));
    }

    public function test_variable_expenses_export_installments_and_descriptions_as_excel(): void
    {
        app(CreateVariableExpenseInstallments::class)->handle([
            'name' => 'Notebook',
            'amount' => 350.5,
            'category_id' => $this->housing->id,
            'due_day' => 22,
            'description' => 'Loja A',
            'month' => DueMonthly::April,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => 3,
        ]);

        $component = Livewire::test(ListVariableExpenses::class)
            ->callAction('export_spreadsheet', data: ['format' => 'xlsx']);

        $rows = $this->downloaded($component, 'contas-variaveis-2026-05-20.xlsx');

        $this->assertSame(['Nome', 'Categoria', 'Valor', 'Vencimento', 'Status', 'Pago em', 'Parcela', 'Descrição'], $rows[0]);
        $this->assertCount(2, $rows);
        $this->assertSame(['Notebook', 'Moradia'], array_slice($rows[1], 0, 2));
        $this->assertEquals(350.5, $rows[1][2]);
        $this->assertSame('2026-05-22', $rows[1][3]->format('Y-m-d'));
        $this->assertSame(['Pendente', '', '2/3', 'Loja A'], array_slice($rows[1], 4));
    }

    public function test_fixed_expense_templates_export_every_template(): void
    {
        FixedExpenseTemplate::factory()->create(['name' => 'Aluguel', 'amount' => 1500, 'due_day' => 10, 'category_id' => $this->housing->id]);
        FixedExpenseTemplate::factory()->inactive()->create(['name' => 'Academia', 'amount' => 99, 'due_day' => 5, 'category_id' => $this->housing->id]);

        $component = Livewire::test(ListFixedExpenseTemplates::class)
            ->callAction('export_spreadsheet', data: ['format' => 'csv']);

        $rows = $this->downloaded($component, 'gastos-fixos-2026-05-20.csv');

        $this->assertSame(['Nome', 'Categoria', 'Valor', 'Dia do vencimento', 'Ativo'], $rows[0]);
        $this->assertEqualsCanonicalizing([
            ['Aluguel', 'Moradia', '1500,00', '10', 'Sim'],
            ['Academia', 'Moradia', '99,00', '5', 'Não'],
        ], array_slice($rows, 1));
    }

    public function test_the_format_is_excel_by_default(): void
    {
        Livewire::test(ListVariableExpenses::class)
            ->mountAction('export_spreadsheet')
            ->assertActionDataSet(['format' => SpreadsheetFormat::Xlsx])
            ->callMountedAction()
            ->assertFileDownloaded('contas-variaveis-2026-05-20.xlsx');
    }

    public function test_names_that_look_like_formulas_do_not_run_when_the_csv_opens(): void
    {
        $category = Category::factory()->create(['name' => '@SOMA(1;2)']);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)
            ->create(['name' => '=HYPERLINK("http://exemplo.test";"clique")', 'amount' => 50, 'due_day' => 10, 'category_id' => $category->id]);

        $component = Livewire::test(ListFixedExpenses::class)
            ->callAction('export_spreadsheet', data: ['format' => 'csv']);

        $this->assertSame(
            ["'=HYPERLINK(\"http://exemplo.test\";\"clique\")", "'@SOMA(1;2)", '50,00'],
            array_slice($this->downloaded($component, 'contas-fixas-2026-05-20.csv')[1], 0, 3),
        );
    }

    public function test_an_empty_list_exports_only_the_header(): void
    {
        $component = Livewire::test(ListVariableExpenses::class)
            ->callAction('export_spreadsheet', data: ['format' => 'csv']);

        $this->assertSame(
            [['Nome', 'Categoria', 'Valor', 'Vencimento', 'Status', 'Pago em', 'Parcela', 'Descrição']],
            $this->downloaded($component, 'contas-variaveis-2026-05-20.csv'),
        );
    }
}
