<?php

namespace App\Notifications;

use App\Filament\Expenses\Support\Money;
use App\Models\FixedExpense;
use App\Models\User;
use App\Models\VariableExpense;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ExpensesDueTomorrow extends Notification
{
    public function __construct(
        public readonly CarbonInterface $dueDate,
        public readonly Collection $expenses,
    ) {}

    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $count = $this->expenses->count();
        $day = $this->dueDate->format('d/m');

        return (new MailMessage)
            ->subject($count === 1 ? "Uma conta vence amanhã ({$day})" : "{$count} contas vencem amanhã ({$day})")
            ->greeting('Olá, '.str($notifiable->name)->before(' ').'!')
            ->line(($count === 1 ? 'Esta conta vence' : 'Estas contas vencem').' amanhã, '.$this->dueDate->format('d/m/Y').':')
            ->lines($this->expenses->map(fn (FixedExpense|VariableExpense $expense): string => '• '.$this->describe($expense)))
            ->line('Total: '.Money::format((float) $this->expenses->sum('amount')))
            ->action('Abrir o Finance Control', Filament::getPanel('expenses')->getUrl())
            ->salutation('Finance Control');
    }

    private function describe(FixedExpense|VariableExpense $expense): string
    {
        $details = [$expense->category?->name];

        if ($expense instanceof VariableExpense && $expense->installments > 1) {
            $details[] = "parcela {$expense->current_installment} de {$expense->installments}";
        }

        $details = implode(', ', array_filter($details));

        return $expense->name.($details ? " ({$details})" : '').': '.Money::format((float) $expense->amount);
    }
}
