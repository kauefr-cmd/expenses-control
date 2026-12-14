<?php

namespace App\Filament\Expenses\Pages;

use App\Actions\GenerateMonthlyFixedExpenses;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use App\Enums\DueMonthly;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function mount(): void
    {
        $this->filters = [
            'month' => DueMonthly::current()->value,
            'year'  => (string) now()->year,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make()
                    ->schema([
                        Select::make('month')
                            ->label('Mês')
                            ->options(collect(DueMonthly::cases())
                                ->mapWithKeys(fn($case) => [$case->value => $case->getLabel()])
                            )
                            ->default(DueMonthly::current()->value),

                        Select::make('year')
                            ->label('Ano')
                            ->options(function () {
                                $currentYear = now()->year;
                                return collect(range($currentYear - 2, $currentYear + 1))
                                    ->mapWithKeys(fn($year) => [$year => $year]);
                            })
                            ->default(now()->year)
                            ->required(),
                    ])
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

                    TextInput::make('year')
                        ->label('Ano')
                        ->integer()
                        ->minValue(2000)
                        ->maxValue(2100)
                        ->default(now()->year)
                        ->required(),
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
                ->modalSubmitActionLabel('Gerar Despesas'),
        ];
    }
}
