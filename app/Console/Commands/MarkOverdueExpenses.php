<?php

namespace App\Console\Commands;

use App\Actions\MarkOverdueExpenses as MarkOverdueExpensesAction;
use Illuminate\Console\Command;

class MarkOverdueExpenses extends Command
{
    protected $signature = 'expenses:mark-overdue';

    protected $description = 'Marca como atrasadas as contas pendentes com vencimento já passado';

    public function handle(MarkOverdueExpensesAction $markOverdue): int
    {
        $count = $markOverdue->handle(now());

        $this->components->info(match ($count) {
            0 => 'Nenhuma conta atrasada.',
            1 => '1 conta marcada como atrasada.',
            default => "{$count} contas marcadas como atrasadas.",
        });

        return self::SUCCESS;
    }
}
