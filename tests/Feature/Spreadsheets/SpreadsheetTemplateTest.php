<?php

namespace Tests\Feature\Spreadsheets;

use App\Models\User;
use App\Spreadsheets\ImportResult;
use App\Spreadsheets\Imports\FixedExpenseTemplateImporter;
use App\Spreadsheets\Imports\SpreadsheetImporter;
use App\Spreadsheets\Imports\VariableExpenseImporter;
use App\Spreadsheets\SpreadsheetColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ReadsSpreadsheets;
use Tests\TestCase;

class SpreadsheetTemplateTest extends TestCase
{
    use ReadsSpreadsheets;
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<SpreadsheetImporter>, ImportResult}>
     */
    public static function importers(): array
    {
        return [
            'contas variáveis' => [VariableExpenseImporter::class, new ImportResult(9, 2)],
            'gastos fixos' => [FixedExpenseTemplateImporter::class, new ImportResult(2, 1)],
        ];
    }

    /**
     * @param  class-string<SpreadsheetImporter>  $importer
     */
    #[DataProvider('importers')]
    public function test_the_template_has_the_columns_and_a_sheet_explaining_each_one(string $importer): void
    {
        $columns = array_values(app($importer)->columns());
        $sheets = $this->readWorkbook(app($importer)->template());

        $this->assertSame(['Modelo', 'Como preencher'], array_keys($sheets));

        $labels = array_map(fn (SpreadsheetColumn $column): string => $column->label, $columns);
        $this->assertSame($labels, $sheets['Modelo'][0]);

        $instructions = $sheets['Como preencher'];
        $this->assertSame(['Coluna', 'Obrigatória', 'Como preencher'], $instructions[0]);

        foreach ($columns as $index => $column) {
            [$label, $required, $hint] = $instructions[$index + 1];

            $this->assertSame($column->label, $label);
            $this->assertSame($column->required ? 'Sim' : 'Não', $required);
            $this->assertNotSame('', trim($hint), "A coluna {$column->label} está sem explicação.");
        }

        $notes = array_column(array_slice($instructions, count($columns) + 1), 0);
        $this->assertStringContainsString('Apague as linhas de exemplo', $notes[0]);
        $this->assertStringContainsString('nada é importado', implode(' ', $notes));
    }

    /**
     * @param  class-string<SpreadsheetImporter>  $importer
     */
    #[DataProvider('importers')]
    public function test_the_template_imports_as_is_reading_only_the_first_sheet(string $importer, ImportResult $expected): void
    {
        $path = tempnam(sys_get_temp_dir(), 'modelo');
        file_put_contents($path, app($importer)->template());

        try {
            $result = app($importer)->import(User::factory()->create(), $path, 'xlsx');
        } finally {
            unlink($path);
        }

        $this->assertEquals($expected, $result);
    }

    public function test_the_variable_expense_instructions_explain_dates_statuses_and_installments(): void
    {
        $hints = array_column(array_slice($this->readWorkbook(app(VariableExpenseImporter::class)->template())['Como preencher'], 1), 2, 0);

        $this->assertStringContainsString('3/10', $hints['Parcela']);
        $this->assertStringContainsString('dd/mm/aaaa', $hints['Vencimento']);
        $this->assertStringContainsString('Pendente, Pago ou Atrasado', $hints['Status']);
    }
}
