<?php

namespace App\Filament\Expenses\Support;

final class Money
{
    public static function format(float $value): string
    {
        return 'R$ '.number_format($value, 2, ',', '.');
    }
}
