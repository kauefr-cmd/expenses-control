<?php

namespace App\Console\Commands;

use App\Actions\GenerateMonthlyFixedExpenses as GenerateMonthlyFixedExpensesAction;
use App\Enums\DueMonthly;
use Illuminate\Console\Command;

class GenerateMonthlyFixedExpenses extends Command
{
    protected $signature = 'expenses:generate-month
        {--month= : Mês de 1 a 12 (padrão: mês atual)}
        {--year= : Ano com quatro dígitos (padrão: ano atual)}';

    protected $description = 'Gera as contas fixas do mês a partir dos gastos fixos ativos';

    public function handle(GenerateMonthlyFixedExpensesAction $generate): int
    {
        $month = $this->integerOption('month', now()->month, 1, 12);
        $year = $this->integerOption('year', now()->year, 2000, 2100);

        if ($month === null || $year === null) {
            $this->components->error('Período inválido: use --month de 1 a 12 e --year de 2000 a 2100.');

            return self::INVALID;
        }

        $month = DueMonthly::fromNumber($month);
        $period = "{$month->getLabel()}/{$year}";

        $created = $generate->handle($month, $year);

        $this->components->info(match ($created) {
            0 => "Nenhuma conta nova: {$period} já estava gerado.",
            1 => "1 conta gerada para {$period}.",
            default => "{$created} contas geradas para {$period}.",
        });

        return self::SUCCESS;
    }

    private function integerOption(string $name, int $default, int $min, int $max): ?int
    {
        $value = $this->option($name);

        if ($value === null) {
            return $default;
        }

        $value = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);

        return $value === false ? null : $value;
    }
}
