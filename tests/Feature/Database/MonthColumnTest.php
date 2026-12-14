<?php

namespace Tests\Feature\Database;

use App\Enums\DueMonthly;
use App\Models\FixedExpense;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonthColumnTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function periodTables(): array
    {
        return [
            'fixed_expenses' => ['fixed_expenses'],
            'variable_expenses' => ['variable_expenses'],
            'monthly_budgets' => ['monthly_budgets'],
        ];
    }

    #[DataProvider('periodTables')]
    public function test_month_column_is_a_string_matching_the_enum(string $table): void
    {
        $this->assertSame('varchar', Schema::getColumnType($table, 'month'));
    }

    #[DataProvider('periodTables')]
    public function test_period_columns_are_indexed(string $table): void
    {
        $this->assertTrue(Schema::hasIndex($table, ['year', 'month']));
    }

    public function test_month_is_stored_as_the_enum_value(): void
    {
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::from('December'), 2026)->create();

        $this->assertSame('December', DB::table('fixed_expenses')->where('id', $expense->id)->value('month'));
    }

    public function test_a_template_can_only_have_one_fixed_expense_per_period(): void
    {
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::from('March'), 2026)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        FixedExpense::factory()->forPeriod(DueMonthly::from('March'), 2026)->create([
            'fixed_expense_template_id' => $expense->fixed_expense_template_id,
        ]);
    }
}
