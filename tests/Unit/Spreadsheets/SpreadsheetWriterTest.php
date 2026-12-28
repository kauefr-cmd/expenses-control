<?php

namespace Tests\Unit\Spreadsheets;

use App\Spreadsheets\SpreadsheetFormat;
use App\Spreadsheets\SpreadsheetSheet;
use App\Spreadsheets\SpreadsheetWriter;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Tests\Concerns\ReadsSpreadsheets;
use Tests\TestCase;
use ZipArchive;

class SpreadsheetWriterTest extends TestCase
{
    use ReadsSpreadsheets;

    private function write(SpreadsheetFormat $format): string
    {
        return app(SpreadsheetWriter::class)->write($format, ['Nome', 'Valor', 'Vencimento', 'Dia', 'Observação'], [
            ['Aluguel', 1234.5, CarbonImmutable::parse('2026-05-10'), 10, null],
            ['Água; esgoto', 89.9, CarbonImmutable::parse('2026-05-31'), 31, 'Conta "nova"'],
        ]);
    }

    public function test_csv_uses_semicolons_decimal_commas_brazilian_dates_and_a_bom_for_excel(): void
    {
        $content = $this->write(SpreadsheetFormat::Csv);

        $this->assertStringStartsWith("\u{FEFF}Nome;Valor;Vencimento;Dia;Observação", $content);
        $this->assertStringContainsString('Aluguel;1234,50;10/05/2026;10;', $content);

        $this->assertSame([
            ['Nome', 'Valor', 'Vencimento', 'Dia', 'Observação'],
            ['Aluguel', '1234,50', '10/05/2026', '10', ''],
            ['Água; esgoto', '89,90', '31/05/2026', '31', 'Conta "nova"'],
        ], $this->readSpreadsheet($content, 'csv'));
    }

    public function test_xlsx_keeps_numbers_and_dates_as_real_values(): void
    {
        $rows = $this->readSpreadsheet($this->write(SpreadsheetFormat::Xlsx), 'xlsx');

        $this->assertSame(['Nome', 'Valor', 'Vencimento', 'Dia', 'Observação'], $rows[0]);
        $this->assertSame('Aluguel', $rows[1][0]);
        $this->assertEquals(1234.5, $rows[1][1]);
        $this->assertInstanceOf(DateTimeInterface::class, $rows[1][2]);
        $this->assertSame('2026-05-10', $rows[1][2]->format('Y-m-d'));
        $this->assertEquals(10, $rows[1][3]);
        $this->assertSame('Água; esgoto', $rows[2][0]);
        $this->assertSame('Conta "nova"', $rows[2][4]);
    }

    public function test_csv_text_that_would_run_as_a_formula_gets_an_apostrophe_in_front(): void
    {
        $formulas = ['=HYPERLINK("http://exemplo.test";"clique")', '+1+1', '-2+3', '@SOMA(1;2)', "\t=1+1", "\r=1+1", '＝1+1'];

        $content = app(SpreadsheetWriter::class)->write(
            SpreadsheetFormat::Csv,
            ['Nome', 'Valor'],
            [...array_map(fn (string $text): array => [$text, 10.0], $formulas), ['Luz - junho', 10.0]],
        );

        $names = array_column(array_slice($this->readSpreadsheet($content, 'csv'), 1), 0);

        $this->assertSame([...array_map(fn (string $text): string => "'".$text, $formulas), 'Luz - junho'], $names);
    }

    public function test_xlsx_writes_text_that_looks_like_a_formula_as_plain_text(): void
    {
        $formula = '=HYPERLINK("http://exemplo.test","clique")';

        $content = app(SpreadsheetWriter::class)->write(SpreadsheetFormat::Xlsx, ['Nome', 'Categoria'], [
            [$formula, '+SOMA(1;2)'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $content);
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertStringNotContainsString('<f>', $sheet);
        $this->assertSame([$formula, '+SOMA(1;2)'], $this->readSpreadsheet($content, 'xlsx')[1]);
    }

    public function test_a_workbook_writes_each_sheet_in_order_with_its_name_and_column_widths(): void
    {
        $content = app(SpreadsheetWriter::class)->workbook([
            new SpreadsheetSheet(['Nome', 'Valor'], [['Aluguel', 1500.0]], 'Modelo', [18.0, 18.0]),
            new SpreadsheetSheet(['Coluna', 'Como preencher'], [['Nome', 'Nome da conta.'], [], ['=1+1']], 'Como preencher', [20.0, 100.0]),
        ]);

        $sheets = $this->readWorkbook($content);

        $this->assertSame(['Modelo', 'Como preencher'], array_keys($sheets));
        $this->assertSame([['Nome', 'Valor'], ['Aluguel', 1500]], $sheets['Modelo']);
        $this->assertSame([['Coluna', 'Como preencher'], ['Nome', 'Nome da conta.'], ['=1+1']], $sheets['Como preencher']);

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $content);
        $zip = new ZipArchive;
        $zip->open($path);
        $second = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('<col min="1" max="1" width="20" customWidth="true"/>', $second);
        $this->assertStringContainsString('<col min="2" max="2" width="100" customWidth="true"/>', $second);
        $this->assertStringNotContainsString('<f>', $second);
    }
}
