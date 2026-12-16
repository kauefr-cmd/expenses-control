<?php

namespace Tests\Feature\Console;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\User;
use App\Notifications\ExpensesDueTomorrow;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendDueRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(8, 0));

        Notification::fake();
    }

    public function test_reminds_every_user_of_the_expenses_due_tomorrow(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => User::factory()->create()->id, 'due_day' => 21]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => User::factory()->create()->id, 'due_day' => 21]);

        $this->artisan('expenses:send-due-reminders')
            ->expectsOutputToContain('2 lembretes enviados.')
            ->assertSuccessful();

        Notification::assertSentTimes(ExpensesDueTomorrow::class, 2);
    }

    public function test_reports_when_nothing_is_due_tomorrow(): void
    {
        $this->artisan('expenses:send-due-reminders')
            ->expectsOutputToContain('Nenhuma conta vence amanhã.')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_runs_every_day_at_eight_in_the_morning(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'expenses:send-due-reminders'));

        $this->assertNotNull($event, 'expenses:send-due-reminders não está agendado.');
        $this->assertSame('0 8 * * *', $event->expression);
    }
}
