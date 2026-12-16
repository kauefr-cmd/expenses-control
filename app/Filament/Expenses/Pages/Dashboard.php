<?php

namespace App\Filament\Expenses\Pages;

use App\Actions\GenerateMonthlyFixedExpenses;
use App\Enums\DueMonthly;
use App\Filament\Expenses\Support\FormFields;
use App\Filament\Expenses\Support\PeriodFilters;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema(PeriodFilters::fields())
                    ->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_month')
                ->label('Gerar despesas do mês')
                ->icon('heroicon-o-calendar')
                ->schema([
                    Select::make('month')
                        ->label('Mês')
                        ->options(DueMonthly::class)
                        ->default(DueMonthly::current()->value)
                        ->required(),

                    FormFields::year(),
                ])
                ->action(function (array $data, Action $action, GenerateMonthlyFixedExpenses $generate): void {
                    $created = $generate->handle($data['month'], (int) $data['year']);

                    $action->successNotificationTitle(match ($created) {
                        0 => 'Nenhuma despesa nova: o mês já estava gerado',
                        1 => '1 despesa gerada',
                        default => "{$created} despesas geradas",
                    });
                })
                ->modalHeading('Gerar despesas do mês')
                ->modalDescription('As contas do mês atual são geradas automaticamente no dia 1º. Use este botão para gerar outro mês ou incluir gastos fixos cadastrados depois.')
                ->modalSubmitActionLabel('Gerar Despesas'),
        ];
    }
}
