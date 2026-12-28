<?php

namespace App\Spreadsheets;

use App\Enums\ExpenseStatus;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;

final class CellValue
{
    private const EXCEL_EPOCH = '1899-12-30';

    private const LAST_EXCEL_SERIAL = 2958465;

    public static function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && self::trim($value) === '');
    }

    public static function text(mixed $value): string
    {
        $text = match (true) {
            $value === null => '',
            $value instanceof DateTimeInterface => $value->format('d/m/Y'),
            is_bool($value) => $value ? 'Sim' : 'Não',
            default => (string) $value,
        };

        return (string) preg_replace("/^'(?=[=+\\-@\\t\\r\\n＝＋－＠])/u", '', self::trim($text));
    }

    public static function normalized(mixed $value): string
    {
        return Str::of(self::text($value))->ascii()->lower()->squish()->toString();
    }

    public static function preview(mixed $value): string
    {
        return Str::limit(self::text($value), 30);
    }

    public static function amount(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        if (! is_string($value)) {
            return null;
        }

        $text = (string) preg_replace('/[\s\x{00A0}\x{202F}]+|R\$/iu', '', $value);

        $normalized = match (true) {
            (bool) preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $text) => str_replace(['.', ','], ['', '.'], $text),
            (bool) preg_match('/^-?\d+(,\d+)?$/', $text) => str_replace(',', '.', $text),
            (bool) preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $text) => str_replace(',', '', $text),
            (bool) preg_match('/^-?\d+(\.\d+)?$/', $text) => $text,
            default => null,
        };

        return $normalized === null ? null : round((float) $normalized, 2);
    }

    public static function date(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }

        if (is_int($value) || is_float($value)) {
            return $value >= 1 && $value <= self::LAST_EXCEL_SERIAL
                ? CarbonImmutable::parse(self::EXCEL_EPOCH)->addDays((int) $value)
                : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $text = self::trim($value);

        if (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4}|\d{2})$/', $text, $parts)) {
            [, $day, $month, $year] = $parts;
            $year = strlen($year) === 2 ? '20'.$year : $year;
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T][\d:.]+)?$/', $text, $parts)) {
            [, $year, $month, $day] = $parts;
        } else {
            return null;
        }

        return checkdate((int) $month, (int) $day, (int) $year)
            ? CarbonImmutable::create((int) $year, (int) $month, (int) $day)
            : null;
    }

    public static function day(mixed $value): ?int
    {
        if ($value instanceof DateTimeInterface) {
            return (int) $value->format('j');
        }

        $number = self::wholeNumber($value);

        if ($number !== null) {
            return $number >= 1 && $number <= 31 ? $number : null;
        }

        return is_string($value) ? self::date($value)?->day : null;
    }

    public static function status(mixed $value): ?ExpenseStatus
    {
        return match (self::normalized($value)) {
            'pendente', 'a pagar', 'em aberto', 'aberto', 'pending' => ExpenseStatus::Pending,
            'pago', 'paga', 'quitado', 'quitada', 'paid' => ExpenseStatus::Paid,
            'atrasado', 'atrasada', 'vencido', 'vencida', 'overdue' => ExpenseStatus::Overdue,
            default => null,
        };
    }

    public static function boolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return match (self::normalized($value)) {
            'sim', 's', 'x', '1', 'ativo', 'ativa', 'yes', 'true' => true,
            'nao', 'n', '0', 'inativo', 'inativa', 'no', 'false' => false,
            default => null,
        };
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    public static function installment(mixed $value, int $max): ?array
    {
        $number = self::wholeNumber($value);

        [$current, $total] = match (true) {
            $value instanceof DateTimeInterface => [(int) $value->format('j'), (int) $value->format('n')],
            $number !== null => [1, $number],
            (bool) preg_match('/^(\d+)\s*(?:\/|de|of)\s*(\d+)$/', self::normalized($value), $parts) => [(int) $parts[1], (int) $parts[2]],
            default => [0, 0],
        };

        return $current >= 1 && $current <= $total && $total <= $max ? [$current, $total] : null;
    }

    private static function wholeNumber(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return floor($value) === $value ? (int) $value : null;
        }

        return is_string($value) && preg_match('/^\d+$/', self::trim($value)) ? (int) self::trim($value) : null;
    }

    private static function trim(string $value): string
    {
        return (string) preg_replace('/^[\s\x{00A0}\x{202F}]+|[\s\x{00A0}\x{202F}]+$/u', '', $value);
    }
}
