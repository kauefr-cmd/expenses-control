<?php

namespace App\Filament\Expenses\Support;

use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\VariableExpense;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;

final class ExpenseColumns
{
    public const DUE_SOON_DAYS = 3;

    public static function category(): TextColumn
    {
        return TextColumn::make('category.name')
            ->label('Categoria')
            ->badge()
            ->color(fn (FixedExpense|VariableExpense|FixedExpenseTemplate $record): array => Color::hex($record->category->color))
            ->searchable()
            ->visibleFrom('md');
    }

    public static function paidAt(): TextColumn
    {
        return TextColumn::make('paid_at')
            ->label('Pago em')
            ->date('d/m/Y')
            ->placeholder('—')
            ->sortable()
            ->toggleable()
            ->visibleFrom('md');
    }

    public static function dueDate(): TextColumn
    {
        return TextColumn::make('due_day')
            ->label('Vencimento')
            ->state(fn (FixedExpense|VariableExpense $record) => $record->dueDate())
            ->date('d/m/Y')
            ->sortable()
            ->color(fn (FixedExpense|VariableExpense $record): ?string => self::dueColor($record))
            ->description(fn (FixedExpense|VariableExpense $record): ?string => self::dueDescription($record));
    }

    public static function dueColor(FixedExpense|VariableExpense $record): ?string
    {
        if ($record->status === ExpenseStatus::Paid) {
            return null;
        }

        $days = $record->daysUntilDue();

        if ($record->status === ExpenseStatus::Overdue || $days < 0) {
            return 'danger';
        }

        return $days <= self::DUE_SOON_DAYS ? 'warning' : null;
    }

    public static function dueDescription(FixedExpense|VariableExpense $record): ?string
    {
        if ($record->status === ExpenseStatus::Paid) {
            return null;
        }

        $days = $record->daysUntilDue();

        return match (true) {
            $days === -1 => 'Atrasada há 1 dia',
            $days < 0 => 'Atrasada há '.abs($days).' dias',
            $days === 0 => 'Vence hoje',
            $days === 1 => 'Vence amanhã',
            $days <= self::DUE_SOON_DAYS => "Vence em {$days} dias",
            default => null,
        };
    }
}
