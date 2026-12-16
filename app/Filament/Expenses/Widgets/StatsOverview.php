<?php

namespace App\Filament\Expenses\Widgets;

use App\Enums\DueMonthly;
use App\Filament\Expenses\Support\Money;
use App\Filament\Expenses\Widgets\Concerns\InteractsWithPeriodFilters;
use App\Services\ExpenseSummaryService;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    use InteractsWithPeriodFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $month = $this->filteredMonth();
        $year = $this->filteredYear();

        $previousDate = CarbonImmutable::create($year, $month->number(), 1)->subMonth();
        $previousMonth = DueMonthly::fromNumber($previousDate->month);

        $service = app(ExpenseSummaryService::class);
        $summary = $service->forPeriod($month, $year);
        $previous = $service->forPeriod($previousMonth, $previousDate->year);

        $reference = mb_strtolower($previousMonth->getLabel())
            .($previousDate->year === $year ? '' : " de {$previousDate->year}");

        $total = $summary->total();
        $balance = $summary->balance();

        return [
            $this->compared(Stat::make('Salário', Money::format($summary->salary)), $summary->salary, $previous->salary, $reference, higherIsBetter: true)
                ->icon('heroicon-o-banknotes'),

            $this->compared(Stat::make('Gastos Fixos', Money::format($summary->fixed)), $summary->fixed, $previous->fixed, $reference),

            $this->compared(Stat::make('Gastos Variáveis', Money::format($summary->variable)), $summary->variable, $previous->variable, $reference),

            $this->compared(Stat::make('Total Gasto', Money::format($total)), $total, $previous->total(), $reference),

            Stat::make('Contas Pendentes', Money::format($summary->pending))
                ->description('Contas pendentes do mês')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Contas Atrasadas', Money::format($summary->overdue))
                ->description('Contas vencidas e não pagas')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make('Contas Pagas', Money::format($summary->paid))
                ->description('Contas já pagas do mês')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Saldo', Money::format($balance))
                ->description($balance >= 0 ? 'Saldo positivo' : 'Saldo negativo')
                ->descriptionIcon($balance >= 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down')
                ->color($balance >= 0 ? 'success' : 'danger')
                ->icon('heroicon-o-scale'),
        ];
    }

    private function compared(Stat $stat, float $current, float $previous, string $reference, bool $higherIsBetter = false): Stat
    {
        if ($previous <= 0) {
            return $stat
                ->description($higherIsBetter ? "Sem salário em {$reference}" : "Sem gastos em {$reference}")
                ->color('gray');
        }

        $change = (int) round(($current - $previous) / $previous * 100);

        if ($change === 0) {
            return $stat
                ->description("Estável em relação a {$reference}")
                ->descriptionIcon('heroicon-o-minus')
                ->color('gray');
        }

        return $stat
            ->description(sprintf('%+d%% em relação a %s', $change, $reference))
            ->descriptionIcon($change > 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down')
            ->color(($change > 0) === $higherIsBetter ? 'success' : 'danger');
    }
}
