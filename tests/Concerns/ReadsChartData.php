<?php

namespace Tests\Concerns;

use Filament\Widgets\ChartWidget;
use Livewire\Features\SupportTesting\Testable;

trait ReadsChartData
{
    /**
     * Dados que o widget de gráfico entrega ao Chart.js.
     *
     * @return array<string, mixed>
     */
    protected function chartData(Testable $component): array
    {
        /** @var ChartWidget $widget */
        $widget = $component->instance();

        return (fn (): array => $this->getCachedData())->call($widget);
    }
}
