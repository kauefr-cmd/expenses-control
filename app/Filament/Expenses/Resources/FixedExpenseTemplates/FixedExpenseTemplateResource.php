<?php

namespace App\Filament\Expenses\Resources\FixedExpenseTemplates;

use App\Filament\Expenses\NavigationGroup;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\CreateFixedExpenseTemplate;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\EditFixedExpenseTemplate;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Pages\ListFixedExpenseTemplates;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Schemas\FixedExpenseTemplateForm;
use App\Filament\Expenses\Resources\FixedExpenseTemplates\Tables\FixedExpenseTemplatesTable;
use App\Models\FixedExpenseTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FixedExpenseTemplateResource extends Resource
{
    public const IN_USE_MESSAGE = 'Este gasto fixo já gerou contas mensais. Para não gerar novas contas, desative-o.';

    protected static ?string $model = FixedExpenseTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Records;

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Gasto fixo';

    protected static ?string $pluralModelLabel = 'Gastos fixos';

    public static function form(Schema $schema): Schema
    {
        return FixedExpenseTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FixedExpenseTemplatesTable::configure($table);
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
            'index' => ListFixedExpenseTemplates::route('/'),
            'create' => CreateFixedExpenseTemplate::route('/create'),
            'edit' => EditFixedExpenseTemplate::route('/{record}/edit'),
        ];
    }
}
