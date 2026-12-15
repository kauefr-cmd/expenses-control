<?php

namespace App\Filament\Expenses\Resources\MonthlyBudgets\Tables;

use App\Filament\Expenses\Support\PeriodFilters;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MonthlyBudgetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('month')
                    ->label('Mês')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByPeriod($direction)),

                TextColumn::make('year')
                    ->label('Ano')
                    ->sortable(),

                TextColumn::make('budget_amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make('total')->label('Total')->money('BRL')),
            ])
            ->filters([
                PeriodFilters::month(),
                PeriodFilters::year(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
