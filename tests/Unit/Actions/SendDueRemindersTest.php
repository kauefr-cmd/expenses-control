<?php

namespace Tests\Unit\Actions;

use App\Actions\SendDueReminders;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\User;
use App\Models\VariableExpense;
use App\Notifications\ExpensesDueTomorrow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendDueRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20)->setTime(8, 0));

        Notification::fake();
    }

    private function send(string $date): int
    {
        return app(SendDueReminders::class)->handle(CarbonImmutable::parse($date));
    }

    /**
     * @param  Collection<int, Model>  $expenses
     * @return list<string>
     */
    private function keys(Collection $expenses): array
    {
        return $expenses->map(fn (Model $expense): string => class_basename($expense).':'.$expense->getKey())->sort()->values()->all();
    }

    public function test_each_user_gets_one_email_with_only_their_unpaid_expenses_due_that_day(): void
    {
        $ana = User::factory()->create();
        $bruno = User::factory()->create();
        $carla = User::factory()->create();

        $rent = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $ana->id, 'due_day' => 21]);
        $market = VariableExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $ana->id, 'due_day' => 21]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->withStatus(ExpenseStatus::Paid)->create(['user_id' => $ana->id, 'due_day' => 21]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $ana->id, 'due_day' => 20]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $ana->id, 'due_day' => 22]);
        $gym = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $bruno->id, 'due_day' => 21]);
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $carla->id, 'due_day' => 25]);

        $this->assertSame(2, $this->send('2026-05-21'));

        Notification::assertSentTo($ana, ExpensesDueTomorrow::class, fn (ExpensesDueTomorrow $notification): bool => $this->keys($notification->expenses) === $this->keys(collect([$rent, $market]))
            && $notification->dueDate->toDateString() === '2026-05-21');
        Notification::assertSentTo($bruno, ExpensesDueTomorrow::class, fn (ExpensesDueTomorrow $notification): bool => $this->keys($notification->expenses) === $this->keys(collect([$gym])));
        Notification::assertNotSentTo($carla, ExpensesDueTomorrow::class);
        Notification::assertSentTimes(ExpensesDueTomorrow::class, 2);
    }

    public function test_nothing_is_sent_when_no_expense_is_due_that_day(): void
    {
        FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['due_day' => 25]);

        $this->assertSame(0, $this->send('2026-05-21'));

        Notification::assertNothingSent();
    }

    public function test_the_first_day_of_next_year_is_found_across_the_turn_of_the_year(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31));
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::January, 2027)->create(['due_day' => 1]);

        $this->assertSame(1, $this->send('2027-01-01'));

        Notification::assertSentTo($expense->user, ExpensesDueTomorrow::class);
    }

    public function test_a_due_day_the_month_does_not_have_is_reminded_on_its_last_day(): void
    {
        $this->travelTo(now()->setDate(2026, 4, 29));
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::April, 2026)->create(['due_day' => 31]);

        $this->assertSame(1, $this->send('2026-04-30'));

        Notification::assertSentTo($expense->user, ExpensesDueTomorrow::class);
    }
}
