<?php

namespace Tests\Feature\Database;

use App\Models\User;
use Database\Seeders\ExpensesSeeder;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    public function test_every_migration_can_be_rolled_back_with_data_and_run_again(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        User::factory()->create();
        $this->seed(ExpensesSeeder::class);

        $this->artisan('migrate:reset')->assertSuccessful();

        foreach (['categories', 'fixed_expense_templates', 'fixed_expenses', 'variable_expenses', 'monthly_budgets'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} deveria ter sido removida.");
        }

        $this->artisan('migrate')->assertSuccessful();
        User::factory()->create();
        $this->seed(ExpensesSeeder::class);

        $this->assertTrue(Schema::hasColumns('fixed_expenses', ['fixed_expense_template_id', 'month', 'year', 'status']));
        $this->assertTrue(Schema::hasColumns('fixed_expenses', ['paid_at']));
        $this->assertFalse(Schema::hasColumn('fixed_expense_templates', 'status'));
        $this->assertTrue(Schema::hasColumn('fixed_expenses', 'receipt_path'));
        $this->assertTrue(Schema::hasColumn('variable_expenses', 'receipt_path'));
        $this->assertTrue(Schema::hasColumns('variable_expenses', ['installments', 'current_installment', 'installment_group_id', 'month', 'year', 'status', 'due_day', 'paid_at']));
    }
}
