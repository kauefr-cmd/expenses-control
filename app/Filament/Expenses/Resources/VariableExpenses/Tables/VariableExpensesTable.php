<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Tables;

use App\Filament\Expenses\Actions\DeleteInstallmentGroupAction;
use App\Filament\Expenses\Actions\MarkAsPaidBulkAction;
use App\Filament\Expenses\Actions\ReceiptAction;
use App\Filament\Expenses\Actions\ToggleStatusAction;
use App\Filament\Expenses\Support\ExpenseColumns;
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

                ExpenseColumns::category(),

                ExpenseColumns::dueDate(),

                ExpenseColumns::paidAt(),

                TextColumn::make('month')
                    ->label('Mês')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByPeriod($direction))
                    ->visibleFrom('lg'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->visibleFrom('md'),

                TextColumn::make('current_installment')
                    ->label('Parcela')
                    ->formatStateUsing(fn (int $state, VariableExpense $record): string => $record->installments > 1
                        ? "{$state}/{$record->installments}"
                        : '-')
                    ->visibleFrom('md'),
            ])
            ->stackedOnMobile()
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
                ReceiptAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->label(fn (VariableExpense $record): string => $record->installments > 1 ? 'Excluir parcela' : 'Excluir'),
                DeleteInstallmentGroupAction::make(),
            ])
            ->toolbarActions([
                MarkAsPaidBulkAction::make(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
