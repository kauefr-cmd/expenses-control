<?php

namespace App\Filament\Expenses\Resources\Categories;

use App\Filament\Expenses\Resources\Categories\Pages\CreateCategory;
use App\Filament\Expenses\Resources\Categories\Pages\EditCategory;
use App\Filament\Expenses\Resources\Categories\Pages\ListCategories;
use App\Filament\Expenses\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Expenses\Resources\Categories\Tables\CategoriesTable;
use App\Models\Category;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    public const IN_USE_MESSAGE = 'Há gastos fixos ou contas nesta categoria. Mude a categoria deles antes de excluir.';

    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Categoria';

    protected static ?string $pluralModelLabel = 'Categorias';

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
