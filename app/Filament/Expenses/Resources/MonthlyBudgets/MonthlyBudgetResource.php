<?php

namespace App\Filament\Expenses\Resources\MonthlyBudgets;

use App\Filament\Expenses\NavigationGroup;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\CreateMonthlyBudget;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\EditMonthlyBudget;
use App\Filament\Expenses\Resources\MonthlyBudgets\Pages\ListMonthlyBudgets;
use App\Filament\Expenses\Resources\MonthlyBudgets\Schemas\MonthlyBudgetForm;
use App\Filament\Expenses\Resources\MonthlyBudgets\Tables\MonthlyBudgetsTable;
use App\Models\MonthlyBudget;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MonthlyBudgetResource extends Resource
{
    protected static ?string $model = MonthlyBudget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Month;

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $recordTitleAttribute = 'month';

    protected static bool $isGloballySearchable = false;

    protected static ?string $modelLabel = 'Salário';

    protected static ?string $pluralModelLabel = 'Salários';

    public static function getRecordTitle(?Model $record): string
    {
        if (! $record instanceof MonthlyBudget) {
            return static::getModelLabel();
        }

        return "{$record->month->getLabel()} de {$record->year}";
    }

    public static function form(Schema $schema): Schema
    {
        return MonthlyBudgetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonthlyBudgetsTable::configure($table);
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
            'index' => ListMonthlyBudgets::route('/'),
            'create' => CreateMonthlyBudget::route('/create'),
            'edit' => EditMonthlyBudget::route('/{record}/edit'),
        ];
    }
}
