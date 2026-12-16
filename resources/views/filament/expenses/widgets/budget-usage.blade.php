@php
    $pollingInterval = $this->getPollingInterval();
@endphp

<x-filament-widgets::widget
    :attributes="
        (new \Illuminate\View\ComponentAttributeBag)
            ->merge([
                'wire:poll.' . $pollingInterval => $pollingInterval ? true : null,
            ], escape: false)
    "
>
    <x-filament::section heading="Salário comprometido" :description="$period">
        @if (! $hasSalary)
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem">
                <p style="color: var(--gray-500)">Nenhum salário cadastrado para {{ $period }}.</p>

                <x-filament::link :href="$createSalaryUrl" icon="heroicon-m-plus">
                    Cadastrar salário
                </x-filament::link>
            </div>
        @else
            <div style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0.75rem">
                <span style="font-size: 1.5rem; font-weight: 600">{{ $percent }}%</span>
                <span style="color: var(--gray-500)">{{ $total }} de {{ $salary }}</span>
            </div>

            <div
                role="progressbar"
                aria-label="Salário comprometido"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ min($percent, 100) }}"
                aria-valuetext="{{ $percent }}% do salário"
                style="display: flex; height: 0.75rem; margin-top: 0.75rem; overflow: hidden; border-radius: 9999px; background-color: color-mix(in oklab, var(--gray-400) 25%, transparent)"
            >
                @foreach ($segments as $segment)
                    <div
                        title="{{ $segment['label'] }}: {{ $segment['amount'] }}"
                        style="width: {{ $segment['width'] }}%; background-color: var(--{{ $segment['color'] }}-500)"
                    ></div>
                @endforeach
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem 1.5rem; margin-top: 0.75rem; font-size: 0.875rem">
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem 1.25rem">
                    @foreach ($segments as $segment)
                        <span style="display: inline-flex; align-items: center; gap: 0.375rem">
                            <span style="width: 0.625rem; height: 0.625rem; border-radius: 9999px; background-color: var(--{{ $segment['color'] }}-500)"></span>
                            {{ $segment['label'] }}: {{ $segment['amount'] }}
                        </span>
                    @endforeach
                </div>

                @if ($isOverBudget)
                    <span style="font-weight: 600; color: var(--danger-500)">Os gastos passam o salário em {{ $remaining }}</span>
                @else
                    <span style="font-weight: 600">Livre: {{ $remaining }}</span>
                @endif
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
