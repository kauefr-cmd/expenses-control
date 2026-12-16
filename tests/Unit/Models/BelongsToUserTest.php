<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\User;
use App\Models\VariableExpense;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BelongsToUserTest extends TestCase
{
    use RefreshDatabase;

    public static function models(): array
    {
        return [
            'categoria' => [Category::class],
            'gasto fixo' => [FixedExpenseTemplate::class],
            'conta fixa' => [FixedExpense::class],
            'conta variável' => [VariableExpense::class],
            'salário' => [MonthlyBudget::class],
        ];
    }

    #[DataProvider('models')]
    public function test_a_new_record_belongs_to_the_logged_in_user(string $model): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $record = $model::factory()->make(['user_id' => null]);
        $record->save();

        $this->assertSame($user->id, $record->user_id);
        $this->assertTrue($record->user->is($user));
    }

    #[DataProvider('models')]
    public function test_an_owner_given_explicitly_is_kept(string $model): void
    {
        $this->actingAs(User::factory()->create());
        $owner = User::factory()->create();

        $record = $model::factory()->create(['user_id' => $owner->id]);

        $this->assertSame($owner->id, $record->user_id);
    }

    #[DataProvider('models')]
    public function test_the_logged_in_user_only_sees_their_own_records(string $model): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = $model::factory()->create(['user_id' => $user->id]);
        $model::factory()->create(['user_id' => $other->id]);

        $this->actingAs($user);

        $this->assertSame([$mine->id], $model::query()->pluck('id')->all());
        $this->assertNull($model::query()->find($mine->id + 1));
    }

    #[DataProvider('models')]
    public function test_without_anyone_logged_in_every_record_is_visible(string $model): void
    {
        $model::factory()->create(['user_id' => User::factory()->create()->id]);
        $model::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->assertSame(2, $model::query()->count());
    }

    #[DataProvider('models')]
    public function test_a_record_cannot_be_saved_without_an_owner(string $model): void
    {
        $this->expectException(QueryException::class);

        $model::factory()->create(['user_id' => null]);
    }

    public function test_the_user_has_each_kind_of_record(): void
    {
        $user = User::factory()->create();

        Category::factory()->create(['user_id' => $user->id]);
        FixedExpenseTemplate::factory()->create(['user_id' => $user->id]);
        FixedExpense::factory()->create(['user_id' => $user->id]);
        VariableExpense::factory()->create(['user_id' => $user->id]);
        MonthlyBudget::factory()->create(['user_id' => $user->id]);

        $this->assertSame(5, $user->categories()->count());
        $this->assertSame(2, $user->fixedExpenseTemplates()->count());
        $this->assertSame(1, $user->fixedExpenses()->count());
        $this->assertSame(1, $user->variableExpenses()->count());
        $this->assertSame(1, $user->monthlyBudgets()->count());
    }
}
