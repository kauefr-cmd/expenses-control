<?php

namespace App\Spreadsheets;

use App\Enums\ExpenseStatus;
use Carbon\CarbonImmutable;
use Closure;

final class SpreadsheetRow
{
    private array $errors = [];

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, SpreadsheetColumn>  $columns
     */
    public function __construct(
        public readonly int $line,
        private readonly array $values,
        private readonly array $columns,
    ) {}

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function isBlank(string $field): bool
    {
        return CellValue::isBlank($this->values[$field] ?? null);
    }

    public function text(string $field, int $maxLength = 255): ?string
    {
        return $this->read($field, function (mixed $value) use ($field, $maxLength): ?string {
            $text = CellValue::text($value);

            if (mb_strlen($text) > $maxLength) {
                $this->fail($field, "passa de {$maxLength} caracteres");

                return null;
            }

            return $text;
        });
    }

    public function amount(string $field, float $min, float $max): ?float
    {
        return $this->read($field, function (mixed $value) use ($field, $min, $max): ?float {
            $amount = CellValue::amount($value);

            if ($amount === null) {
                return $this->invalid($field, $value, 'não é um valor em reais');
            }

            if ($amount < $min || $amount > $max) {
                $this->fail($field, 'o valor precisa ficar entre '.number_format($min, 2, ',', '.').' e '.number_format($max, 2, ',', '.'));

                return null;
            }

            return $amount;
        });
    }

    public function date(string $field, int $minYear, int $maxYear): ?CarbonImmutable
    {
        return $this->read($field, function (mixed $value) use ($field, $minYear, $maxYear): ?CarbonImmutable {
            $date = CellValue::date($value);

            if ($date === null) {
                return $this->invalid($field, $value, 'não é uma data completa; use dd/mm/aaaa, por exemplo 10/05/2026');
            }

            if ($date->year < $minYear || $date->year > $maxYear) {
                $this->fail($field, "a data precisa ficar entre {$minYear} e {$maxYear}");

                return null;
            }

            return $date;
        });
    }

    public function day(string $field): ?int
    {
        return $this->read($field, fn (mixed $value): ?int => CellValue::day($value)
            ?? $this->invalid($field, $value, 'não é um dia entre 1 e 31'));
    }

    public function status(string $field): ?ExpenseStatus
    {
        return $this->read($field, fn (mixed $value): ?ExpenseStatus => CellValue::status($value)
            ?? $this->invalid($field, $value, 'não é um status conhecido; use Pendente, Pago ou Atrasado'));
    }

    public function boolean(string $field): ?bool
    {
        return $this->read($field, fn (mixed $value): ?bool => CellValue::boolean($value)
            ?? $this->invalid($field, $value, 'precisa ser Sim ou Não'));
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    public function installment(string $field, int $max): ?array
    {
        return $this->read($field, fn (mixed $value): ?array => CellValue::installment($value, $max)
            ?? $this->invalid($field, $value, "não é uma parcela válida; use 3/10 (parcela 3 de 10), até {$max} parcelas"));
    }

    public function fail(string $field, string $problem): void
    {
        $this->errors[] = "Linha {$this->line}, coluna {$this->columns[$field]->label}: {$problem}.";
    }

    private function read(string $field, Closure $parse): mixed
    {
        $value = $this->values[$field] ?? null;

        if (CellValue::isBlank($value)) {
            if ($this->columns[$field]->required) {
                $this->fail($field, 'está vazia');
            }

            return null;
        }

        return $parse($value);
    }

    private function invalid(string $field, mixed $value, string $problem): null
    {
        $this->fail($field, '"'.CellValue::preview($value).'" '.$problem);

        return null;
    }
}
