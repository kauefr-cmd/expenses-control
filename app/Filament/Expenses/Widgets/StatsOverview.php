<?php

namespace App\Filament\Expenses\Widgets;

use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $summary = app(ExpenseSummaryService::class)
            ->forPeriod($this->filteredMonth(), $this->filteredYear());

        $total = $summary->total();
        $balance = $summary->balance();

        return [
            Stat::make('Salário', $this->money($summary->salary))
                ->description('Orçamento do mês')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('success')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Gastos Fixos', $this->money($summary->fixed))
                ->description('Contas fixas do mês')
                ->descriptionIcon('heroicon-o-arrow-trending-down')
                ->color('warning'),

            Stat::make('Gastos Variáveis', $this->money($summary->variable))
                ->description('Contas variáveis do mês')
                ->descriptionIcon('heroicon-o-arrow-trending-down')
                ->color('warning'),

            Stat::make('Total Gasto', $this->money($total))
                ->description('Total do mês')
                ->descriptionIcon('heroicon-o-arrow-trending-down')
                ->color('danger'),

            Stat::make('Contas Pendentes', $this->money($summary->pending))
                ->description('Contas pendentes do mês')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Contas Atrasadas', $this->money($summary->overdue))
                ->description('Contas vencidas e não pagas')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make('Contas Pagas', $this->money($summary->paid))
                ->description('Contas já pagas do mês')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Saldo', $this->money($balance))
                ->description($balance >= 0 ? 'Saldo positivo' : 'Saldo negativo')
                ->descriptionIcon($balance >= 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down')
                ->color($balance >= 0 ? 'success' : 'danger')
                ->icon('heroicon-o-scale'),
        ];
    }

    private function money(float $value): string
    {
        return 'R$ '.number_format($value, 2, ',', '.');
    }
}
