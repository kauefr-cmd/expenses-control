<?php

namespace App\Filament\Expenses\Support;

use App\Enums\ExpenseStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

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

    public static function status(): Select
    {
        return Select::make('status')
            ->label('Status')
            ->options(ExpenseStatus::class)
            ->default(ExpenseStatus::Pending)
            ->required()
            ->live()
            ->afterStateUpdated(fn (mixed $state, Set $set) => $set('paid_at', self::isPaid($state) ? today()->toDateString() : null));
    }

    public static function paidAt(): DatePicker
    {
        return DatePicker::make('paid_at')
            ->label('Pago em')
            ->native(false)
            ->displayFormat('d/m/Y')
            ->maxDate(fn (): string => today()->endOfDay()->toDateTimeString())
            ->visible(fn (Get $get): bool => self::isPaid($get('status')));
    }

    private static function isPaid(mixed $status): bool
    {
        return $status === ExpenseStatus::Paid || $status === ExpenseStatus::Paid->value;
    }
}
