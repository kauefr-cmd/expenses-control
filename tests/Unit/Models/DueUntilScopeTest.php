<?php

namespace Tests\Unit\Models;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DueUntilScopeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function models(): array
    {
        return [
            'conta fixa' => [FixedExpense::class],
            'conta variável' => [VariableExpense::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<array{DueMonthly, int, int}>  $expenses  mês, ano e dia do vencimento
     * @return list<string> "mês/ano/dia" das contas encontradas
     */
    private function dueUntil(string $model, string $date, array $expenses): array
    {
        foreach ($expenses as [$month, $year, $dueDay]) {
            $model::factory()->forPeriod($month, $year)->create(['due_day' => $dueDay]);
        }

        return $model::query()
            ->dueUntil(CarbonImmutable::parse($date))
            ->get()
            ->map(fn (Model $expense): string => "{$expense->month->value}/{$expense->year}/{$expense->due_day}")
            ->sort()
            ->values()
            ->all();
    }

    #[DataProvider('models')]
    public function test_includes_earlier_periods_and_the_month_up_to_the_day(string $model): void
    {
        $found = $this->dueUntil($model, '2026-05-27', [
            [DueMonthly::December, 2025, 31],
            [DueMonthly::April, 2026, 30],
            [DueMonthly::May, 2026, 27],
            [DueMonthly::May, 2026, 28],
            [DueMonthly::June, 2026, 1],
            [DueMonthly::January, 2027, 1],
        ]);

        $this->assertSame(['April/2026/30', 'December/2025/31', 'May/2026/27'], $found);
    }

    #[DataProvider('models')]
    public function test_on_the_last_day_of_the_month_includes_days_the_month_does_not_have(string $model): void
    {
        $found = $this->dueUntil($model, '2026-04-30', [
            [DueMonthly::April, 2026, 30],
            [DueMonthly::April, 2026, 31],
            [DueMonthly::May, 2026, 1],
        ]);

        $this->assertSame(['April/2026/30', 'April/2026/31'], $found);
    }

    #[DataProvider('models')]
    public function test_before_the_last_day_leaves_out_the_rest_of_the_month(string $model): void
    {
        $found = $this->dueUntil($model, '2026-04-29', [
            [DueMonthly::April, 2026, 29],
            [DueMonthly::April, 2026, 30],
            [DueMonthly::April, 2026, 31],
        ]);

        $this->assertSame(['April/2026/29'], $found);
    }

    #[DataProvider('models')]
    public function test_crosses_the_turn_of_the_year(string $model): void
    {
        $found = $this->dueUntil($model, '2027-01-03', [
            [DueMonthly::December, 2026, 31],
            [DueMonthly::January, 2027, 3],
            [DueMonthly::January, 2027, 4],
            [DueMonthly::February, 2027, 1],
        ]);

        $this->assertSame(['December/2026/31', 'January/2027/3'], $found);
    }
}
