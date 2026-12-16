<?php

namespace App\Filament\Expenses\Resources\Categories\Tables;

use App\Filament\Expenses\Actions\DeleteUnlessInUseAction;
use App\Filament\Expenses\Actions\DeleteUnlessInUseBulkAction;
use App\Filament\Expenses\Resources\Categories\CategoryResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')
                    ->label('Cor'),

                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->alignCenter(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteUnlessInUseAction::make()
                    ->inUseMessage(CategoryResource::IN_USE_MESSAGE),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteUnlessInUseBulkAction::make()
                        ->inUseMessage(fn (int $count): string => $count === 1
                            ? '1 categoria está em uso e não foi excluída.'
                            : "{$count} categorias estão em uso e não foram excluídas."),
                ]),
            ]);
    }
}
