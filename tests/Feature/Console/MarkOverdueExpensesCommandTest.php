<?php

namespace Tests\Feature\Console;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkOverdueExpensesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_overdue_expenses_using_the_application_clock(): void
    {
        $this->travelTo(now()->setDate(2026, 5, 20));

        $fixed = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 10]);
        $variable = VariableExpense::factory()->forPeriod(DueMonthly::April, 2026)->create(['due_day' => 25]);
        $notYet = VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 25]);

        $this->artisan('expenses:mark-overdue')
            ->expectsOutputToContain('2 contas marcadas como atrasadas.')
            ->assertSuccessful();

        $this->assertSame(ExpenseStatus::Overdue, $fixed->fresh()->status);
        $this->assertSame(ExpenseStatus::Overdue, $variable->fresh()->status);
        $this->assertSame(ExpenseStatus::Pending, $notYet->fresh()->status);
    }

    public function test_reports_when_nothing_is_overdue(): void
    {
        $this->artisan('expenses:mark-overdue')
            ->expectsOutputToContain('Nenhuma conta atrasada.')
            ->assertSuccessful();
    }

    public function test_runs_every_day_shortly_after_midnight(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'expenses:mark-overdue'));

        $this->assertNotNull($event, 'expenses:mark-overdue não está agendado.');
        $this->assertSame('10 0 * * *', $event->expression);
    }
}
