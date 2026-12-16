<?php

namespace App\Console\Commands;

use App\Actions\SendDueReminders as SendDueRemindersAction;
use Illuminate\Console\Command;

class SendDueReminders extends Command
{
    protected $signature = 'expenses:send-due-reminders';

    protected $description = 'Envia por e-mail, a cada usuário, as contas que vencem amanhã';

    public function handle(SendDueRemindersAction $sendReminders): int
    {
        $sent = $sendReminders->handle(today()->addDay());

        $this->components->info(match ($sent) {
            0 => 'Nenhuma conta vence amanhã.',
            1 => '1 lembrete enviado.',
            default => "{$sent} lembretes enviados.",
        });

        return self::SUCCESS;
    }
}
