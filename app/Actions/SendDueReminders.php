<?php

namespace App\Actions;

use App\Models\FixedExpense;
use App\Models\User;
use App\Models\VariableExpense;
use App\Notifications\ExpensesDueTomorrow;
use App\Services\ExpenseSummaryService;
use Carbon\CarbonInterface;

class SendDueReminders
{
    public function __construct(private ExpenseSummaryService $summary) {}

    public function handle(CarbonInterface $dueDate): int
    {
        $expensesByUser = $this->summary
            ->unpaidDueUntil($dueDate)
            ->filter(fn (FixedExpense|VariableExpense $expense): bool => $expense->dueDate()->isSameDay($dueDate))
            ->groupBy('user_id');

        $users = User::query()->whereKey($expensesByUser->keys())->get();

        $users->each(fn (User $user) => $user->notify(new ExpensesDueTomorrow($dueDate, $expensesByUser[$user->id]->values())));

        return $users->count();
    }
}
