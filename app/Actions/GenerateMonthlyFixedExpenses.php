<?php

namespace App\Actions;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpenseTemplate;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyFixedExpenses
{
    /**
     * @return int quantidade de contas criadas
     */
    public function handle(DueMonthly $month, int $year): int
    {
        return DB::transaction(function () use ($month, $year): int {
            $created = 0;

            $templates = FixedExpenseTemplate::query()
                ->where('active', true)
                ->get();

            foreach ($templates as $template) {
                $expense = $template->fixedExpenses()->firstOrCreate(
                    [
                        'month' => $month,
                        'year' => $year,
                    ],
                    [
                        'user_id' => $template->user_id,
                        'name' => $template->name,
                        'amount' => $template->amount,
                        'category_id' => $template->category_id,
                        'due_day' => $template->due_day,
                        'status' => ExpenseStatus::Pending,
                        'active' => true,
                    ],
                );

                if ($expense->wasRecentlyCreated) {
                    $created++;
                }
            }

            return $created;
        });
    }
}
