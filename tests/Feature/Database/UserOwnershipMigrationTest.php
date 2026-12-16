<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class UserOwnershipMigrationTest extends TestCase
{
    private const TABLES = [
        'categories',
        'fixed_expense_templates',
        'fixed_expenses',
        'variable_expenses',
        'monthly_budgets',
    ];

    private const MIGRATION = 'database/migrations/2026_12_16_152125_add_user_id_to_expense_tables.php';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION])->assertSuccessful();

        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'user_id'), "{$table} não deveria ter user_id antes da migration.");
        }
    }

    private function insertUser(string $email): int
    {
        return DB::table('users')->insertGetId([
            'name' => $email,
            'email' => $email,
            'password' => 'secret',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertExpenses(): void
    {
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $period = ['month' => 'May', 'year' => 2026];

        $categoryId = DB::table('categories')->insertGetId(['name' => 'Moradia', ...$timestamps]);

        $templateId = DB::table('fixed_expense_templates')->insertGetId([
            'name' => 'Aluguel', 'amount' => 1500, 'due_day' => 10, 'category_id' => $categoryId,
            'active' => true, 'status' => 'pending', ...$timestamps,
        ]);

        DB::table('fixed_expenses')->insert([
            'fixed_expense_template_id' => $templateId, 'name' => 'Aluguel', 'amount' => 1500, 'due_day' => 10,
            'category_id' => $categoryId, 'active' => true, 'status' => 'pending', ...$period, ...$timestamps,
        ]);

        DB::table('variable_expenses')->insert([
            'name' => 'Mercado', 'amount' => 450, 'due_day' => 5, 'category_id' => $categoryId,
            'installments' => 1, 'current_installment' => 1, 'status' => 'pending', ...$period, ...$timestamps,
        ]);

        DB::table('monthly_budgets')->insert(['budget_amount' => 5000, ...$period, ...$timestamps]);
    }

    public function test_existing_records_go_to_the_first_user_and_the_owner_becomes_required(): void
    {
        $firstUser = $this->insertUser('primeiro@example.com');
        $this->insertUser('segundo@example.com');
        $this->insertExpenses();

        $this->artisan('migrate')->assertSuccessful();

        foreach (self::TABLES as $table) {
            $this->assertSame([$firstUser], DB::table($table)->distinct()->pluck('user_id')->all(), $table);

            $column = collect(Schema::getColumns($table))->firstWhere('name', 'user_id');
            $this->assertFalse($column['nullable'], "{$table}.user_id deveria ser obrigatório.");

            $foreignKey = collect(Schema::getForeignKeys($table))
                ->first(fn (array $key): bool => $key['columns'] === ['user_id']);
            $this->assertSame('users', $foreignKey['foreign_table'] ?? null, "{$table}.user_id deveria apontar para users.");
            $this->assertSame('restrict', strtolower($foreignKey['on_delete']), "{$table}.user_id deveria impedir excluir o usuário.");
        }
    }

    public function test_an_empty_database_needs_no_user(): void
    {
        $this->artisan('migrate')->assertSuccessful();

        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'user_id'), $table);
        }
    }

    public function test_records_without_any_user_stop_the_migration_and_change_nothing(): void
    {
        $this->insertExpenses();

        try {
            Artisan::call('migrate');

            $this->fail('A migration deveria ter parado por falta de usuário.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('não há usuário para ser o dono', $exception->getMessage());
        }

        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'user_id'), "{$table} não deveria ter mudado.");
        }
    }
}
