<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Schemas;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\FormFields;
use App\Models\VariableExpense;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class VariableExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormFields::name(),

                FormFields::money(),

                Select::make('category_id')
                    ->label('Categoria')
                    ->relationship('category', 'name')
                    ->required(),

                FormFields::dueDay(),

                Textarea::make('description')
                    ->label('Descrição')
                    ->columnSpanFull(),

                Select::make('month')
                    ->label('Mês')
                    ->options(DueMonthly::class)
                    ->default(DueMonthly::current()->value)
                    ->required(),

                FormFields::year(),

                Select::make('status')
                    ->label('Status')
                    ->options(ExpenseStatus::class)
                    ->default(ExpenseStatus::Pending)
                    ->required(),

                TextInput::make('installments')
                    ->label('Parcelas')
                    ->helperText('Cria uma conta por mês, com este valor em cada parcela.')
                    ->integer()
                    ->default(1)
                    ->minValue(1)
                    ->maxValue(60)
                    ->required()
                    ->visibleOn('create'),

                Toggle::make('apply_to_other_installments')
                    ->label(fn (VariableExpense $record): string => $record->otherInstallments()->count() === 1
                        ? 'Aplicar também à outra parcela desta compra'
                        : 'Aplicar também às outras '.$record->otherInstallments()->count().' parcelas desta compra')
                    ->helperText('Nome, valor, categoria, descrição e dia do vencimento. O mês, o ano e o status de cada parcela não mudam.')
                    ->dehydrated(false)
                    ->visible(fn (string $operation, ?VariableExpense $record): bool => $operation === 'edit'
                        && (bool) $record?->otherInstallments()->exists())
                    ->columnSpanFull(),
            ]);
    }
}
