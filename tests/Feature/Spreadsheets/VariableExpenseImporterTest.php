<?php

namespace Tests\Feature\Spreadsheets;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\CategoryColors;
use App\Models\Category;
use App\Models\User;
use App\Models\VariableExpense;
use App\Spreadsheets\ImportResult;
use App\Spreadsheets\Imports\VariableExpenseImporter;
use App\Spreadsheets\SpreadsheetFormat;
use App\Spreadsheets\SpreadsheetImportException;
use App\Spreadsheets\SpreadsheetWriter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use ZipArchive;

class VariableExpenseImporterTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'Nome;Categoria;Valor;Vencimento;Status;Pago em;Parcela;Descrição';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(10, 0));

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function import(string $content, string $extension = 'csv', bool $importDuplicates = false): ImportResult
    {
        $path = tempnam(sys_get_temp_dir(), 'importacao');
        file_put_contents($path, $content);

        try {
            return app(VariableExpenseImporter::class)->import($this->user, $path, $extension, $importDuplicates);
        } finally {
            unlink($path);
        }
    }

    /**
     * @return list<string>
     */
    private function errors(string $content, string $extension = 'csv'): array
    {
        try {
            $this->import($content, $extension);
        } catch (SpreadsheetImportException $exception) {
            return $exception->errors;
        }

        $this->fail('A importação deveria ter falhado.');
    }

    private function expense(string $name, int $installment = 1): VariableExpense
    {
        return VariableExpense::query()->where('name', $name)->where('current_installment', $installment)->sole();
    }

    public function test_rows_become_expenses_and_missing_categories_are_created(): void
    {
        $food = Category::factory()->create(['name' => 'Alimentação']);

        $result = $this->import(implode("\n", [
            self::HEADER,
            'Mercado;alimentacao;450,90;25/05/2026;Pendente;;;Compras do mês',
            'Farmácia;Saúde;R$ 1.234,56;18/05/2026;Pago;18/05/2026;;',
            'Uber;Transporte;35.5;2026-06-02;;;;',
        ]));

        $this->assertEquals(new ImportResult(records: 3, categories: 2), $result);

        $market = $this->expense('Mercado');
        $this->assertSame($food->id, $market->category_id);
        $this->assertSame('450.90', $market->amount);
        $this->assertSame([25, DueMonthly::May, 2026], [$market->due_day, $market->month, $market->year]);
        $this->assertSame(ExpenseStatus::Pending, $market->status);
        $this->assertSame('Compras do mês', $market->description);
        $this->assertSame([1, 1, $market->id], [$market->installments, $market->current_installment, $market->installment_group_id]);

        $pharmacy = $this->expense('Farmácia');
        $this->assertSame('1234.56', $pharmacy->amount);
        $this->assertSame(ExpenseStatus::Paid, $pharmacy->status);
        $this->assertSame('2026-05-18', $pharmacy->paid_at->toDateString());

        $uber = $this->expense('Uber');
        $this->assertSame([2, DueMonthly::June, 2026], [$uber->due_day, $uber->month, $uber->year]);
        $this->assertNull($uber->description);

        $this->assertSame(
            [$this->user->id],
            VariableExpense::query()->pluck('user_id')->unique()->values()->all(),
        );
        $this->assertSame(
            [CategoryColors::forIndex(1), CategoryColors::forIndex(2)],
            Category::query()->whereIn('name', ['Saúde', 'Transporte'])->orderBy('id')->pluck('color')->all(),
        );
    }

    public function test_status_and_payment_date_fill_each_other(): void
    {
        $this->import(implode("\n", [
            self::HEADER,
            'Sem data;Casa;10;05/05/2026;Pago;;;',
            'Só a data;Casa;10;05/05/2026;;04/05/2026;;',
            'Venceu;Casa;10;10/04/2026;Atrasado;;;',
            'Ainda não venceu;Casa;10;10/06/2026;Atrasado;;;',
            'Pendente com data;Casa;10;10/06/2026;Pendente;04/05/2026;;',
        ]));

        $this->assertSame([ExpenseStatus::Paid, '2026-05-20'], [$this->expense('Sem data')->status, $this->expense('Sem data')->paid_at->toDateString()]);
        $this->assertSame([ExpenseStatus::Paid, '2026-05-04'], [$this->expense('Só a data')->status, $this->expense('Só a data')->paid_at->toDateString()]);
        $this->assertSame(ExpenseStatus::Overdue, $this->expense('Venceu')->status);
        $this->assertSame(ExpenseStatus::Pending, $this->expense('Ainda não venceu')->status);
        $this->assertSame([ExpenseStatus::Pending, null], [$this->expense('Pendente com data')->status, $this->expense('Pendente com data')->paid_at]);
    }

    public function test_an_installment_creates_the_remaining_months_of_the_purchase(): void
    {
        $result = $this->import(self::HEADER."\nNotebook;Eletrônicos;350;15/11/2026;;;3/5;Loja A");

        $this->assertSame(3, $result->records);

        $installments = VariableExpense::query()->orderBy('current_installment')->get();

        $this->assertSame([3, 4, 5], $installments->pluck('current_installment')->all());
        $this->assertSame([5], $installments->pluck('installments')->unique()->values()->all());
        $this->assertSame(
            ['November 2026', 'December 2026', 'January 2027'],
            $installments->map(fn (VariableExpense $expense): string => "{$expense->month->value} {$expense->year}")->all(),
        );
        $this->assertSame([$installments->first()->id], $installments->pluck('installment_group_id')->unique()->values()->all());
        $this->assertSame(['Loja A'], $installments->pluck('description')->unique()->values()->all());
    }

    public function test_reimporting_every_installment_of_an_export_does_not_duplicate_them(): void
    {
        $result = $this->import(implode("\n", [
            self::HEADER,
            'Fone;Eletrônicos;100,00;10/07/2026;Pendente;;3/3;',
            'Fone;Eletrônicos;100,00;10/05/2026;Pago;10/05/2026;1/3;',
            'Fone;Eletrônicos;100,00;10/06/2026;Pendente;;2/3;',
            'Fone;Eletrônicos;100,00;10/07/2026;Pendente;;1/3;Outra compra',
        ]));

        $this->assertSame(6, $result->records);

        $groups = VariableExpense::query()->orderBy('year')->orderBy('id')->get()->groupBy('installment_group_id');

        $this->assertCount(2, $groups);
        $this->assertSame(
            [[1, 'May', 'paid'], [2, 'June', 'pending'], [3, 'July', 'pending']],
            $groups->first()->map(fn (VariableExpense $expense): array => [$expense->current_installment, $expense->month->value, $expense->status->value])->all(),
        );
        $this->assertSame(
            [[1, 'July'], [2, 'August'], [3, 'September']],
            $groups->last()->map(fn (VariableExpense $expense): array => [$expense->current_installment, $expense->month->value])->all(),
        );
    }

    public function test_importing_the_same_file_twice_skips_what_already_exists(): void
    {
        $file = implode("\n", [
            self::HEADER,
            'Mercado;Alimentação;450,90;25/05/2026;;;;',
            'Notebook;Eletrônicos;350;31/05/2026;;;2/3;',
        ]);

        $this->import($file);
        $result = $this->import($file);

        $this->assertEquals(new ImportResult(0, 0, ['Mercado (25/05/2026)', 'Notebook (31/05/2026)', 'Notebook (30/06/2026)']), $result);
        $this->assertSame(3, VariableExpense::query()->count());

        $this->assertSame(3, $this->import($file, importDuplicates: true)->records);
        $this->assertSame(6, VariableExpense::query()->count());
    }

    public function test_duplicates_match_by_name_amount_due_date_and_installment(): void
    {
        $this->import(self::HEADER."\nMercado;Alimentação;450,90;31/05/2026;;;;");
        VariableExpense::query()->sole()->update(['month' => DueMonthly::June]);

        $result = $this->import(implode("\n", [
            self::HEADER,
            'MERCADO;Categoria nova;450,90;30/06/2026;Pago;;;',
            'Mercado;Alimentação;450,91;30/06/2026;;;;',
            'Mercado;Alimentação;450,90;29/06/2026;;;;',
            'Mercado;Alimentação;450,90;30/06/2026;;;1/2;',
        ]));

        $this->assertEquals(new ImportResult(4, 0, ['MERCADO (30/06/2026)']), $result);
        $this->assertFalse(Category::query()->where('name', 'Categoria nova')->exists());
    }

    public function test_equal_rows_are_only_skipped_as_many_times_as_they_exist(): void
    {
        $row = 'Uber;Transporte;20;25/05/2026;;;;';

        $this->assertSame(2, $this->import(implode("\n", [self::HEADER, $row, $row]))->records);

        $result = $this->import(implode("\n", [self::HEADER, $row, $row, $row]));

        $this->assertSame([1, 2], [$result->records, count($result->skipped)]);
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function test_a_missing_installment_goes_back_to_its_purchase(int $missing): void
    {
        $file = self::HEADER."\nNotebook;Eletrônicos;350;25/05/2026;;;1/3;";

        $this->import($file);
        $group = $this->expense('Notebook')->installment_group_id;
        $this->expense('Notebook', $missing)->delete();

        $this->assertSame(1, $this->import($file)->records);
        $this->assertSame($group, $this->expense('Notebook', $missing)->installment_group_id);
    }

    public function test_expenses_of_other_users_do_not_count_as_duplicates(): void
    {
        $file = self::HEADER."\nMercado;Alimentação;450,90;25/05/2026;;;;";
        $this->import($file);

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->assertEquals(new ImportResult(1, 1), $this->import($file));
    }

    public function test_any_error_cancels_the_whole_import_and_lists_every_problem(): void
    {
        $errors = $this->errors(implode("\n", [
            self::HEADER,
            'Mercado;Alimentação;450,90;10/05/2026;;;;',
            ';Saúde;abc;31/02/2026;talvez;;11/10;',
            'Uber;Transporte;0;10;Pago;25/05/2026;;',
        ]));

        $this->assertSame([
            'Linha 3, coluna Nome: está vazia.',
            'Linha 3, coluna Valor: "abc" não é um valor em reais.',
            'Linha 3, coluna Vencimento: "31/02/2026" não é uma data completa; use dd/mm/aaaa, por exemplo 10/05/2026.',
            'Linha 3, coluna Status: "talvez" não é um status conhecido; use Pendente, Pago ou Atrasado.',
            'Linha 3, coluna Parcela: "11/10" não é uma parcela válida; use 3/10 (parcela 3 de 10), até 60 parcelas.',
            'Linha 4, coluna Valor: o valor precisa ficar entre 0,01 e 99.999.999,99.',
            'Linha 4, coluna Vencimento: "10" não é uma data completa; use dd/mm/aaaa, por exemplo 10/05/2026.',
            'Linha 4, coluna Pago em: a data de pagamento não pode estar no futuro.',
        ], $errors);

        $this->assertSame(0, VariableExpense::query()->count());
        $this->assertSame(0, Category::query()->count());
    }

    public function test_the_header_may_sit_below_a_title_with_columns_in_any_order(): void
    {
        $this->import(implode("\r\n", [
            'Minhas contas de 2026',
            '',
            'Vencimento,Valor (R$),Observação,Conta,Categoria,Coluna extra',
            '10/05/2026,"1.234,56",Nota,Mercado,Alimentação,ignorar',
        ]));

        $market = $this->expense('Mercado');
        $this->assertSame(['1234.56', 'Nota', 'Alimentação'], [$market->amount, $market->description, $market->category->name]);

        $this->assertSame(
            ['Linha 5, coluna Valor: "dez reais" não é um valor em reais.'],
            $this->errors(implode("\n", [
                'Minhas contas de 2026',
                '',
                'Vencimento,Valor,Conta,Categoria',
                '10/05/2026,10,Luz,Casa',
                '10/05/2026,dez reais,Água,Casa',
            ])),
        );
    }

    public function test_csv_saved_by_excel_in_windows_1252_keeps_its_accents(): void
    {
        $this->import(mb_convert_encoding(
            "Nome;Categoria;Valor;Vencimento\nAçaí;Alimentação;20,00;10/05/2026",
            'Windows-1252',
            'UTF-8',
        ));

        $this->assertSame('Alimentação', $this->expense('Açaí')->category->name);
    }

    public function test_an_exported_xlsx_imports_back_with_formula_looking_text_kept_as_text(): void
    {
        $content = app(SpreadsheetWriter::class)->write(SpreadsheetFormat::Xlsx, explode(';', self::HEADER), [
            ['=HYPERLINK("http://exemplo.test";"clique")', 'Casa', 80.5, CarbonImmutable::parse('2026-05-10'), 'Pago', CarbonImmutable::parse('2026-05-09'), null, null],
        ]);

        $this->import($content, 'xlsx');

        $expense = $this->expense('=HYPERLINK("http://exemplo.test";"clique")');
        $this->assertSame(['80.50', 10, DueMonthly::May, '2026-05-09'], [$expense->amount, $expense->due_day, $expense->month, $expense->paid_at->toDateString()]);
    }

    public function test_formula_cells_import_the_value_excel_saved_never_the_formula(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'formula');
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Nome', 'Categoria', 'Valor', 'Vencimento']));
        $writer->addRow(new Row([
            new StringCell('PLACEHOLDER', null),
            new StringCell('Casa', null),
            new FormulaCell('=SUM(1,2)', null),
            new StringCell('10/05/2026', null),
        ]));
        $writer->close();

        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet = (string) preg_replace('/<c r="A2"[^>]*>.*?<\/c>/', '<c r="A2" t="str"><f>CONCAT("Mer","cado")</f><v>Mercado</v></c>', $sheet);
        $sheet = (string) preg_replace('/<c r="C2"([^>]*)><f>SUM\(1,2\)<\/f><\/c>/', '<c r="C2"$1><f>SUM(1,2)</f><v>3</v></c>', $sheet);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        $content = (string) file_get_contents($path);
        unlink($path);

        $this->import($content, 'xlsx');

        $this->assertSame('3.00', $this->expense('Mercado')->amount);
    }

    public function test_missing_columns_unsupported_files_and_empty_sheets_are_explained(): void
    {
        $this->assertSame(
            ['A planilha não tem as colunas Categoria e Vencimento. Baixe o modelo para ver o formato.'],
            $this->errors("Nome;Valor\nMercado;10"),
        );
        $this->assertSame(['A planilha está vazia.'], $this->errors("\n\n"));
        $this->assertSame(['A planilha não tem nenhuma linha abaixo do cabeçalho.'], $this->errors(self::HEADER."\n;;;;\n"));
        $this->assertSame(['O arquivo precisa ser .xlsx ou .csv.'], $this->errors('qualquer coisa', 'txt'));
        $this->assertSame(
            ['Não foi possível ler o arquivo. Confira se ele é mesmo uma planilha .xlsx ou .csv.'],
            $this->errors(self::HEADER, 'xlsx'),
        );
    }

    public function test_large_files_are_refused(): void
    {
        $this->assertSame(
            ['O arquivo passa de 1 MB. Divida a planilha em arquivos menores.'],
            $this->errors(self::HEADER."\n".str_repeat('x', 1024 * 1024)),
        );

        $this->assertSame(
            ['A planilha passa de 1.000 linhas. Divida em arquivos menores.'],
            $this->errors(self::HEADER."\n".str_repeat("Luz;Casa;10;10/05/2026;;;;\n", 1001)),
        );

        $this->assertSame(
            ['A planilha geraria 5.040 contas com as parcelas; o limite é 5.000 por importação.'],
            $this->errors(self::HEADER."\n".str_repeat("Carro;Transporte;10;10/05/2026;;;60;\n", 84)),
        );
        $this->assertSame(0, Category::query()->count());
    }

    public function test_a_compressed_xlsx_that_would_expand_too_much_is_refused(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bomba');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', str_repeat('0', 21 * 1024 * 1024));
        $zip->close();

        $content = (string) file_get_contents($path);
        unlink($path);

        $this->assertLessThan(1024 * 1024, strlen($content));
        $this->assertSame(['A planilha é grande demais. Divida em arquivos menores.'], $this->errors($content, 'xlsx'));
    }

    public function test_categories_of_other_users_are_never_used(): void
    {
        $someoneElses = Category::factory()->create(['name' => 'Alimentação', 'user_id' => User::factory()->create()->id]);

        $result = $this->import(self::HEADER."\nMercado;Alimentação;10;10/05/2026;;;;");

        $this->assertSame(1, $result->categories);
        $category = $this->expense('Mercado')->category;
        $this->assertNotSame($someoneElses->id, $category->id);
        $this->assertSame($this->user->id, $category->user_id);
    }
}
