<?php

namespace App\Filament\Expenses\Resources\FixedExpenses\Tables;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Actions\ToggleStatusAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->searchable(),

                TextColumn::make('due_day')
                    ->label('Dia do vencimento')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('active')
                    ->label('Ativo/Inativo')
                    ->boolean(),

                TextColumn::make('month')
                    ->label('Mês')
                    ->getStateUsing(fn($record) => $record->month->getLabel())
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(fn($record) => $record->status->getLabel())
                    ->badge()
                    ->color(fn($record) => $record->status->getColor()),
            ])
            ->filters([
                SelectFilter::make('month')
                    ->label('Mês')
                    ->options(DueMonthly::class)
                    ->default(DueMonthly::current()->value),
            ])
            ->recordActions([
                ToggleStatusAction::make(),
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
