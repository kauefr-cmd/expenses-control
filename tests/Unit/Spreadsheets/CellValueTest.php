<?php

namespace Tests\Unit\Spreadsheets;

use App\Enums\ExpenseStatus;
use App\Spreadsheets\CellValue;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CellValueTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            'número' => [1234.5, 1234.5],
            'inteiro' => [80, 80.0],
            'vírgula decimal' => ['89,90', 89.9],
            'milhar com ponto' => ['1.234,56', 1234.56],
            'milhar sem centavos' => ['1.500', 1500.0],
            'ponto decimal' => ['1234.56', 1234.56],
            'milhar com vírgula' => ['1,234.56', 1234.56],
            'com R$ e espaços' => ['R$ 1.234,56', 1234.56],
            'com espaço não separável' => ["R$\u{00A0}99,00", 99.0],
            'arredonda' => ['10,555', 10.56],
            'texto' => ['abc', null],
            'dois separadores decimais' => ['1,2,3', null],
            'data' => [new DateTimeImmutable('2026-05-10'), null],
        ];
    }

    #[DataProvider('amounts')]
    public function test_amounts_in_brazilian_and_international_formats(mixed $value, ?float $expected): void
    {
        $this->assertSame($expected, CellValue::amount($value));
    }

    public static function dates(): array
    {
        return [
            'dd/mm/aaaa' => ['10/05/2026', '2026-05-10'],
            'd/m/aaaa' => ['1/2/2026', '2026-02-01'],
            'dd/mm/aa' => ['10/05/26', '2026-05-10'],
            'com traço' => ['10-05-2026', '2026-05-10'],
            'com ponto' => ['10.05.2026', '2026-05-10'],
            'ISO' => ['2026-05-10', '2026-05-10'],
            'ISO com hora' => ['2026-05-10 00:00:00', '2026-05-10'],
            'data do Excel' => [new DateTimeImmutable('2026-05-10 13:45'), '2026-05-10'],
            'número de série do Excel' => [46152, '2026-05-10'],
            'dia inexistente' => ['31/02/2026', null],
            'mês e dia trocados' => ['05/31/2026', null],
            'só o dia' => ['10', null],
            'texto' => ['amanhã', null],
        ];
    }

    #[DataProvider('dates')]
    public function test_dates(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, CellValue::date($value)?->format('Y-m-d'));
    }

    public function test_days_come_from_numbers_or_dates(): void
    {
        $this->assertSame(10, CellValue::day(10));
        $this->assertSame(10, CellValue::day('10'));
        $this->assertSame(31, CellValue::day(31.0));
        $this->assertSame(15, CellValue::day('15/03/2026'));
        $this->assertSame(15, CellValue::day(new DateTimeImmutable('2026-03-15')));
        $this->assertNull(CellValue::day(0));
        $this->assertNull(CellValue::day(32));
        $this->assertNull(CellValue::day(10.5));
        $this->assertNull(CellValue::day('dez'));
    }

    public function test_statuses_ignore_case_and_accents(): void
    {
        $this->assertSame(ExpenseStatus::Pending, CellValue::status('Pendente'));
        $this->assertSame(ExpenseStatus::Pending, CellValue::status('a pagar'));
        $this->assertSame(ExpenseStatus::Paid, CellValue::status('PAGO'));
        $this->assertSame(ExpenseStatus::Paid, CellValue::status('Paga'));
        $this->assertSame(ExpenseStatus::Overdue, CellValue::status(' atrasado '));
        $this->assertNull(CellValue::status('talvez'));
    }

    public function test_yes_and_no(): void
    {
        $this->assertTrue(CellValue::boolean('Sim'));
        $this->assertTrue(CellValue::boolean(true));
        $this->assertTrue(CellValue::boolean(1));
        $this->assertFalse(CellValue::boolean('Não'));
        $this->assertFalse(CellValue::boolean('nao'));
        $this->assertFalse(CellValue::boolean('Inativo'));
        $this->assertNull(CellValue::boolean('talvez'));
    }

    public function test_installments(): void
    {
        $this->assertSame([3, 10], CellValue::installment('3/10', 60));
        $this->assertSame([3, 10], CellValue::installment('3 de 10', 60));
        $this->assertSame([1, 12], CellValue::installment(12, 60));
        $this->assertSame([1, 12], CellValue::installment('12', 60));
        $this->assertSame([3, 10], CellValue::installment(new DateTimeImmutable('2026-10-03'), 60));
        $this->assertNull(CellValue::installment('11/10', 60));
        $this->assertNull(CellValue::installment('0/10', 60));
        $this->assertNull(CellValue::installment('1/61', 60));
        $this->assertNull(CellValue::installment(new DateTimeImmutable('2026-03-10'), 60));
        $this->assertNull(CellValue::installment('várias', 60));
    }

    public function test_text_is_trimmed_and_loses_the_apostrophe_the_csv_export_adds_before_formulas(): void
    {
        $this->assertSame('Aluguel', CellValue::text("  Aluguel\u{00A0}"));
        $this->assertSame('=HYPERLINK("x")', CellValue::text('\'=HYPERLINK("x")'));
        $this->assertSame('@SOMA(1;2)', CellValue::text("'@SOMA(1;2)"));
        $this->assertSame("'Aspas'", CellValue::text("'Aspas'"));
        $this->assertSame('10/05/2026', CellValue::text(new DateTimeImmutable('2026-05-10')));
        $this->assertSame('123', CellValue::text(123));
    }

    public function test_blank_cells(): void
    {
        $this->assertTrue(CellValue::isBlank(null));
        $this->assertTrue(CellValue::isBlank(''));
        $this->assertTrue(CellValue::isBlank(" \u{00A0} "));
        $this->assertFalse(CellValue::isBlank(0));
        $this->assertFalse(CellValue::isBlank('0'));
    }
}
