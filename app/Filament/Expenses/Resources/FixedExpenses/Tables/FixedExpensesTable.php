<?php

namespace App\Filament\Expenses\Resources\FixedExpenses\Tables;

use App\Filament\Expenses\Actions\MarkAsPaidBulkAction;
use App\Filament\Expenses\Actions\ReceiptAction;
use App\Filament\Expenses\Actions\ToggleStatusAction;
use App\Filament\Expenses\Support\ExpenseColumns;
use App\Filament\Expenses\Support\ExpenseFilters;
use App\Filament\Expenses\Support\PeriodFilters;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FixedExpensesTable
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

                IconColumn::make('active')
                    ->label('Ativo/Inativo')
                    ->boolean()
                    ->visibleFrom('lg'),

                TextColumn::make('month')
                    ->label('Mês')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByPeriod($direction))
                    ->visibleFrom('lg'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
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
