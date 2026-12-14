<?php

namespace App\Filament\Expenses\Support;

use Filament\Forms\Components\TextInput;

/**
 * Campos repetidos nos formulários do painel, com as mesmas regras de
 * validação em todos eles.
 */
final class FormFields
{
    /**
     * Maior valor que cabe nas colunas decimal(10, 2).
     */
    public const MAX_AMOUNT = 99_999_999.99;

    public const MIN_YEAR = 2000;

    public const MAX_YEAR = 2100;

    public static function name(): TextInput
    {
        return TextInput::make('name')
            ->label('Nome')
            ->required()
            ->maxLength(255);
    }

    public static function money(string $name = 'amount', string $label = 'Valor', float $minValue = 0.01): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->required()
            ->numeric()
            ->minValue($minValue)
            ->maxValue(self::MAX_AMOUNT)
            ->prefix('R$');
    }

    public static function dueDay(): TextInput
    {
        return TextInput::make('due_day')
            ->label('Dia do vencimento')
            ->required()
            ->integer()
            ->minValue(1)
            ->maxValue(31);
    }

    public static function year(): TextInput
    {
        return TextInput::make('year')
            ->label('Ano')
            ->required()
            ->integer()
            ->minValue(self::MIN_YEAR)
            ->maxValue(self::MAX_YEAR)
            ->default(now()->year);
    }
}
