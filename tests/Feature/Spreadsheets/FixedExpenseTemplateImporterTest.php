<?php

namespace Tests\Feature\Spreadsheets;

use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use App\Spreadsheets\ImportResult;
use App\Spreadsheets\Imports\FixedExpenseTemplateImporter;
use App\Spreadsheets\SpreadsheetImportException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixedExpenseTemplateImporterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function import(string $csv): ImportResult
    {
        $path = tempnam(sys_get_temp_dir(), 'importacao');
        file_put_contents($path, $csv);

        try {
            return app(FixedExpenseTemplateImporter::class)->import($this->user, $path, 'csv');
        } finally {
            unlink($path);
        }
    }

    public function test_templates_are_created_active_by_default(): void
    {
        Category::factory()->create(['name' => 'Moradia']);

        $result = $this->import(implode("\n", [
            'Nome;Categoria;Valor;Dia do vencimento;Ativo',
            'Aluguel;moradia;1.500,00;5;Sim',
            'Academia;Saúde;99,90;10/03/2026;Não',
            'Internet;Moradia;119.9;20;',
        ]));

        $this->assertEquals(new ImportResult(records: 3, categories: 1), $result);

        $this->assertSame(
            [
                ['Aluguel', 'Moradia', '1500.00', 5, true],
                ['Academia', 'Saúde', '99.90', 10, false],
                ['Internet', 'Moradia', '119.90', 20, true],
            ],
            FixedExpenseTemplate::query()->with('category')->orderBy('id')->get()
                ->map(fn (FixedExpenseTemplate $template): array => [$template->name, $template->category->name, $template->amount, $template->due_day, $template->active])
                ->all(),
        );
        $this->assertSame([ExpenseStatus::Pending], FixedExpenseTemplate::query()->pluck('status')->unique()->values()->all());
        $this->assertSame([$this->user->id], FixedExpenseTemplate::query()->pluck('user_id')->unique()->values()->all());
    }

    public function test_the_export_header_and_the_short_vencimento_header_both_work(): void
    {
        $this->import("Nome;Categoria;Valor;Vencimento\nLuz;Casa;150;15");

        $this->assertSame(15, FixedExpenseTemplate::query()->sole()->due_day);
    }

    public function test_templates_that_already_exist_are_skipped(): void
    {
        $header = "Nome;Categoria;Valor;Dia do vencimento\n";
        $this->import("{$header}Aluguel;Moradia;1500;5");

        $result = $this->import("{$header}aluguel;Moradia;1.500,00;5\nAluguel;Moradia;1600;5");

        $this->assertEquals(new ImportResult(1, 0, ['aluguel (dia 5)']), $result);
        $this->assertSame(2, FixedExpenseTemplate::query()->count());
    }

    public function test_invalid_rows_cancel_everything(): void
    {
        try {
            $this->import(implode("\n", [
                'Nome;Categoria;Valor;Dia do vencimento;Ativo',
                'Aluguel;Moradia;1500;5;Sim',
                'Luz;Casa;150;32;talvez',
            ]));
            $this->fail('A importação deveria ter falhado.');
        } catch (SpreadsheetImportException $exception) {
            $this->assertSame([
                'Linha 3, coluna Dia do vencimento: "32" não é um dia entre 1 e 31.',
                'Linha 3, coluna Ativo: "talvez" precisa ser Sim ou Não.',
            ], $exception->errors);
        }

        $this->assertSame(0, FixedExpenseTemplate::query()->count());
        $this->assertSame(0, Category::query()->count());
    }
}
