<?php

namespace App\Filament\Expenses\Resources\FixedExpenseTemplates\Tables;

use App\Filament\Expenses\Actions\DeleteUnlessInUseAction;
use App\Filament\Expenses\Actions\DeleteUnlessInUseBulkAction;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\FixedExpenseTemplateResource;
use App\Filament\Expenses\Support\ExpenseColumns;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FixedExpenseTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->label('Nome'),

                TextColumn::make('amount')
                    ->money('BRL')
                    ->label('Valor')
                    ->sortable(),

                ExpenseColumns::category(),

                TextColumn::make('due_day')
                    ->numeric()
                    ->label('Dia do Vencimento')
                    ->sortable(),

                IconColumn::make('active')
                    ->label('Ativo')
                    ->boolean(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->visibleFrom('md'),
            ])
            ->stackedOnMobile()
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteUnlessInUseAction::make()
                    ->inUseMessage(FixedExpenseTemplateResource::IN_USE_MESSAGE),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteUnlessInUseBulkAction::make()
                        ->inUseMessage(fn (int $count): string => $count === 1
                            ? '1 gasto fixo já gerou contas mensais e não foi excluído.'
                            : "{$count} gastos fixos já geraram contas mensais e não foram excluídos."),
                ]),
            ]);
    }
}
