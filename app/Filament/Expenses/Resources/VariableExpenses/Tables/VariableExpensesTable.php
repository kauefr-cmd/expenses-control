<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Tables;

use App\Filament\Expenses\Actions\MarkAsPaidBulkAction;
use App\Filament\Expenses\Actions\ToggleStatusAction;
use App\Filament\Expenses\Support\ExpenseFilters;
use App\Filament\Expenses\Support\PeriodFilters;
use App\Models\VariableExpense;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VariableExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),

                TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make('total')->label('Total')->money('BRL')),

                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->searchable(),

                TextColumn::make('due_day')
                    ->label('Dia do vencimento')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('month')
                    ->label('Mês')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByPeriod($direction)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                TextColumn::make('current_installment')
                    ->label('Parcela')
                    ->formatStateUsing(fn (int $state, VariableExpense $record): string => $record->installments > 1
                        ? "{$state}/{$record->installments}"
                        : '-'),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('due_day')->orderBy('name'))
            ->filters([
                PeriodFilters::month(),
                PeriodFilters::year(),
                ExpenseFilters::status(),
                ExpenseFilters::category(),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ToggleStatusAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                MarkAsPaidBulkAction::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
