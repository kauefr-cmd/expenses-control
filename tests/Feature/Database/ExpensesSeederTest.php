<?php

namespace Tests\Feature\Database;

use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\User;
use App\Models\VariableExpense;
use Database\Seeders\ExpensesSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ExpensesSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<class-string<Model>>
     */
    private const MODELS = [Category::class, FixedExpenseTemplate::class, FixedExpense::class, VariableExpense::class, MonthlyBudget::class];

    public function test_without_any_user_it_stops_with_instructions_and_creates_nothing(): void
    {
        try {
            $this->seed(ExpensesSeeder::class);

            $this->fail('O seeder deveria ter parado por falta de usuário.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Nenhum usuário cadastrado', $exception->getMessage());
            $this->assertStringContainsString('php artisan make:filament-user', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());

        foreach (self::MODELS as $model) {
            $this->assertSame(0, $model::query()->count(), $model);
        }
    }

    public function test_the_example_data_belongs_to_the_first_user_and_no_user_is_created(): void
    {
        $first = User::factory()->create();
        User::factory()->create();

        $this->seed(ExpensesSeeder::class);

        $this->assertSame(2, User::query()->count());

        foreach (self::MODELS as $model) {
            $this->assertGreaterThan(0, $model::query()->count(), $model);
            $this->assertSame([$first->id], $model::query()->distinct()->pluck('user_id')->all(), $model);
        }
    }
}
