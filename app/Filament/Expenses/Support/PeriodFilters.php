<?php

namespace App\Filament\Expenses\Support;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\MonthlyBudget;
use App\Models\VariableExpense;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;

final class PeriodFilters
{
    public static function month(): SelectFilter
    {
        return SelectFilter::make('month')
            ->label('Mês')
            ->options(DueMonthly::class)
            ->default(DueMonthly::current()->value);
    }

    public static function year(): SelectFilter
    {
        return SelectFilter::make('year')
            ->label('Ano')
            ->options(fn (): array => self::yearOptions())
            ->default((string) now()->year);
    }

    /**
     * Campos do filtro do dashboard. Não podem ficar vazios: os widgets
     * sempre mostram um mês.
     *
     * @return array{Select, Select}
     */
    public static function fields(): array
    {
        return [
            Select::make('month')
                ->label('Mês')
                ->options(DueMonthly::class)
                ->default(DueMonthly::current()->value)
                ->selectablePlaceholder(false),

            Select::make('year')
                ->label('Ano')
                ->options(fn (): array => self::yearOptions())
                ->default((string) now()->year)
                ->selectablePlaceholder(false),
        ];
    }

    /**
     * Anos com contas ou salários cadastrados, mais o atual e o próximo,
     * do mais recente para o mais antigo.
     *
     * @return array<int, string>
     */
    public static function yearOptions(): array
    {
        $years = FixedExpense::query()->select('year')
            ->union(VariableExpense::query()->select('year'))
            ->union(MonthlyBudget::query()->select('year'))
            ->toBase()
            ->pluck('year')
            ->map(fn (mixed $year): int => (int) $year)
            ->push(now()->year, now()->year + 1)
            ->unique()
            ->sortDesc()
            ->values();

        return $years->mapWithKeys(fn (int $year): array => [$year => (string) $year])->all();
    }
}
