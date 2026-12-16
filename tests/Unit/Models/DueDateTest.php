<?php

namespace Tests\Unit\Models;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DueDateTest extends TestCase
{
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
     */
    private function expense(string $model, DueMonthly $month, int $year, int $dueDay): Model
    {
        return new $model(['month' => $month, 'year' => $year, 'due_day' => $dueDay]);
    }

    /**
     * @return array<string, array{DueMonthly, int, int, string}>
     */
    public static function dueDates(): array
    {
        return [
            'dia comum' => [DueMonthly::May, 2026, 10, '2026-05-10'],
            'último dia do mês' => [DueMonthly::January, 2026, 31, '2026-01-31'],
            'dia 31 em abril' => [DueMonthly::April, 2026, 31, '2026-04-30'],
            'dia 30 em fevereiro' => [DueMonthly::February, 2026, 30, '2026-02-28'],
            'fevereiro de ano bissexto' => [DueMonthly::February, 2028, 31, '2028-02-29'],
        ];
    }

    #[DataProvider('dueDates')]
    public function test_due_date_uses_the_last_day_when_the_month_is_shorter(DueMonthly $month, int $year, int $dueDay, string $expected): void
    {
        foreach (self::models() as [$model]) {
            $this->assertSame($expected, $this->expense($model, $month, $year, $dueDay)->dueDate()->toDateString());
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_days_until_due_is_zero_on_the_day_and_negative_after(string $model): void
    {
        $expense = $this->expense($model, DueMonthly::May, 2026, 20);

        $this->assertSame(3, $expense->daysUntilDue(CarbonImmutable::create(2026, 5, 17, 23, 59)));
        $this->assertSame(0, $expense->daysUntilDue(CarbonImmutable::create(2026, 5, 20, 8)));
        $this->assertSame(-1, $expense->daysUntilDue(CarbonImmutable::create(2026, 5, 21)));
        $this->assertSame(-31, $expense->daysUntilDue(CarbonImmutable::create(2026, 6, 20)));
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('models')]
    public function test_days_until_due_uses_the_application_clock_by_default(string $model): void
    {
        $this->travelTo(CarbonImmutable::create(2026, 5, 18, 15));

        $this->assertSame(2, $this->expense($model, DueMonthly::May, 2026, 20)->daysUntilDue());
    }
}
