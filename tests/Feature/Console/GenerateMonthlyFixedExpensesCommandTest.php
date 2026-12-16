<?php

namespace Tests\Feature\Console;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GenerateMonthlyFixedExpensesCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 6, 1)->setTime(0, 5));
    }

    public function test_generates_the_current_month_from_the_active_templates(): void
    {
        FixedExpenseTemplate::factory()->count(2)->create();
        FixedExpenseTemplate::factory()->inactive()->create();

        $this->artisan('expenses:generate-month')
            ->expectsOutputToContain('2 contas geradas para Junho/2026.')
            ->assertSuccessful();

        $this->assertSame(2, FixedExpense::forPeriod(DueMonthly::June, 2026)->count());
        $this->assertSame(2, FixedExpense::count());
    }

    public function test_generates_every_user_month_and_each_expense_keeps_its_owner(): void
    {
        $ana = User::factory()->create();
        $bruno = User::factory()->create();

        $rent = FixedExpenseTemplate::factory()->create(['user_id' => $ana->id]);
        $gym = FixedExpenseTemplate::factory()->create(['user_id' => $bruno->id]);

        $this->artisan('expenses:generate-month')
            ->expectsOutputToContain('2 contas geradas para Junho/2026.')
            ->assertSuccessful();

        $this->assertSame($ana->id, $rent->fixedExpenses()->sole()->user_id);
        $this->assertSame($bruno->id, $gym->fixedExpenses()->sole()->user_id);
    }

    public function test_running_again_only_reports_that_the_month_was_already_generated(): void
    {
        FixedExpenseTemplate::factory()->create();

        $this->artisan('expenses:generate-month')
            ->expectsOutputToContain('1 conta gerada para Junho/2026.')
            ->assertSuccessful();

        $this->artisan('expenses:generate-month')
            ->expectsOutputToContain('Nenhuma conta nova: Junho/2026 já estava gerado.')
            ->assertSuccessful();

        $this->assertSame(1, FixedExpense::count());
    }

    public function test_generates_another_month_and_year_with_the_options(): void
    {
        FixedExpenseTemplate::factory()->create();

        $this->artisan('expenses:generate-month', ['--month' => '1', '--year' => '2027'])
            ->expectsOutputToContain('1 conta gerada para Janeiro/2027.')
            ->assertSuccessful();

        $this->assertSame(1, FixedExpense::forPeriod(DueMonthly::January, 2027)->count());
        $this->assertSame(0, FixedExpense::forPeriod(DueMonthly::June, 2026)->count());
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function invalidOptions(): array
    {
        return [
            'mês zero' => [['--month' => '0']],
            'mês 13' => [['--month' => '13']],
            'mês por extenso' => [['--month' => 'June']],
            'mês decimal' => [['--month' => '6.5']],
            'ano antes de 2000' => [['--year' => '1999']],
            'ano depois de 2100' => [['--year' => '2101']],
            'ano com texto' => [['--year' => 'abc']],
        ];
    }

    /**
     * @param  array<string, string>  $options
     */
    #[DataProvider('invalidOptions')]
    public function test_rejects_an_invalid_period_without_generating_anything(array $options): void
    {
        FixedExpenseTemplate::factory()->create();

        $this->artisan('expenses:generate-month', $options)
            ->expectsOutputToContain('Período inválido')
            ->assertExitCode(2);

        $this->assertSame(0, FixedExpense::count());
    }

    public function test_runs_on_the_first_day_of_every_month_shortly_after_midnight(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'expenses:generate-month'));

        $this->assertNotNull($event, 'expenses:generate-month não está agendado.');
        $this->assertSame('5 0 1 * *', $event->expression);
        $this->assertTrue($event->isDue($this->app));

        $this->travelTo(now()->setDate(2026, 6, 2)->setTime(0, 5));
        $this->assertFalse($event->isDue($this->app));
    }
}
