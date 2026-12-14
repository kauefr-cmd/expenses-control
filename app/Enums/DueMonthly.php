<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use ValueError;

enum DueMonthly: string implements HasLabel
{
    case January = 'January';
    case February = 'February';
    case March = 'March';
    case April = 'April';
    case May = 'May';
    case June = 'June';
    case July = 'July';
    case August = 'August';
    case September = 'September';
    case October = 'October';
    case November = 'November';
    case December = 'December';

    /**
     * Mês corrente, segundo o relógio da aplicação (respeita Carbon::setTestNow).
     */
    public static function current(): self
    {
        return self::fromNumber(now()->month);
    }

    /**
     * Converte o número do mês (1 = janeiro ... 12 = dezembro) no caso do enum.
     *
     * @throws ValueError quando o número está fora de 1..12
     */
    public static function fromNumber(int $month): self
    {
        return self::cases()[$month - 1]
            ?? throw new ValueError("Mês inválido: {$month}. Use um valor entre 1 e 12.");
    }

    /**
     * Número do mês (1 = janeiro ... 12 = dezembro).
     */
    public function number(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function shortLabel(): string
    {
        return mb_substr($this->getLabel(), 0, 3);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::January => 'Janeiro',
            self::February => 'Fevereiro',
            self::March => 'Março',
            self::April => 'Abril',
            self::May => 'Maio',
            self::June => 'Junho',
            self::July => 'Julho',
            self::August => 'Agosto',
            self::September => 'Setembro',
            self::October => 'Outubro',
            self::November => 'Novembro',
            self::December => 'Dezembro',
        };
    }
}
