<?php

namespace Tests\Unit\Actions;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\User;
use App\Models\VariableExpense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CreateVariableExpenseInstallmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 1, 10));

        $this->user = User::factory()->create();

        $this->actingAs($this->user);
    }

    private function create(array $overrides = []): VariableExpense
    {
        return app(CreateVariableExpenseInstallments::class)->handle([
            'name' => 'Notebook',
            'amount' => 350.25,
            'category_id' => Category::factory()->create()->id,
            'due_day' => 15,
            'description' => 'Compra parcelada',
            'month' => DueMonthly::March,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => 1,
            ...$overrides,
        ]);
    }

    private function periods(): array
    {
        return VariableExpense::query()
            ->orderBy('current_installment')
            ->get()
            ->map(fn (VariableExpense $expense): array => [
                $expense->month->value,
                $expense->year,
                $expense->current_installment,
                $expense->installments,
            ])
            ->all();
    }

    public function test_a_single_installment_creates_one_expense_grouped_with_itself(): void
    {
        $expense = $this->create();

        $this->assertTrue($expense->is(VariableExpense::sole()));
        $this->assertSame('Notebook', $expense->name);
        $this->assertSame('350.25', $expense->fresh()->amount);
        $this->assertSame(15, $expense->due_day);
        $this->assertSame('Compra parcelada', $expense->description);
        $this->assertSame(ExpenseStatus::Pending, $expense->status);
        $this->assertSame([['March', 2026, 1, 1]], $this->periods());
        $this->assertSame($expense->id, $expense->installment_group_id);
    }

    public function test_installments_go_to_the_following_months_with_the_same_amount(): void
    {
        $first = $this->create(['installments' => 3]);

        $this->assertSame([
            ['March', 2026, 1, 3],
            ['April', 2026, 2, 3],
            ['May', 2026, 3, 3],
        ], $this->periods());

        $this->assertSame(1, $first->current_installment);
        $this->assertSame(['350.25'], VariableExpense::pluck('amount')->unique()->values()->all());
    }

    public function test_all_installments_share_the_id_of_the_first_as_group(): void
    {
        $first = $this->create(['installments' => 4]);

        $this->assertSame(
            [$first->id],
            VariableExpense::pluck('installment_group_id')->unique()->values()->all(),
        );
    }

    public function test_installments_roll_over_to_the_next_year(): void
    {
        $this->create([
            'month' => DueMonthly::November,
            'installments' => 4,
        ]);

        $this->assertSame([
            ['November', 2026, 1, 4],
            ['December', 2026, 2, 4],
            ['January', 2027, 3, 4],
            ['February', 2027, 4, 4],
        ], $this->periods());
    }

    public function test_long_installment_plans_span_several_years(): void
    {
        $this->create([
            'month' => DueMonthly::January,
            'installments' => 25,
        ]);

        $last = VariableExpense::query()->where('current_installment', 25)->sole();

        $this->assertSame(DueMonthly::January, $last->month);
        $this->assertSame(2028, $last->year);
        $this->assertSame(
            [2026 => 12, 2027 => 12, 2028 => 1],
            VariableExpense::query()->get()->countBy('year')->all(),
        );
    }

    public function test_accepts_the_month_as_the_enum_value(): void
    {
        $this->create([
            'month' => 'December',
            'year' => '2026',
            'installments' => '2',
        ]);

        $this->assertSame([
            ['December', 2026, 1, 2],
            ['January', 2027, 2, 2],
        ], $this->periods());
    }

    public function test_missing_or_invalid_installments_create_a_single_expense(): void
    {
        $this->create(['installments' => null]);
        $this->create(['installments' => 0]);

        $this->assertSame(2, VariableExpense::count());
        $this->assertSame([1], VariableExpense::pluck('installments')->unique()->values()->all());
    }

    public function test_separate_purchases_get_separate_groups(): void
    {
        $tv = $this->create(['name' => 'TV', 'installments' => 2]);
        $phone = $this->create(['name' => 'Celular', 'installments' => 2]);

        $this->assertNotSame($tv->installment_group_id, $phone->installment_group_id);
        $this->assertSame(2, VariableExpense::where('installment_group_id', $tv->id)->count());
        $this->assertSame(2, VariableExpense::where('installment_group_id', $phone->id)->count());
    }

    public function test_every_installment_belongs_to_the_logged_in_user(): void
    {
        $this->create(['installments' => 3]);

        $this->assertSame(
            [$this->user->id, $this->user->id, $this->user->id],
            VariableExpense::query()->orderBy('current_installment')->pluck('user_id')->all(),
        );
    }

    public function test_installments_keep_the_owner_of_the_first_one_when_it_is_given(): void
    {
        $owner = User::factory()->create();

        $this->create(['installments' => 3, 'user_id' => $owner->id]);

        auth()->logout();

        $this->assertSame([$owner->id], VariableExpense::query()->distinct()->pluck('user_id')->all());
        $this->assertSame(3, VariableExpense::query()->count());
    }

    public function test_nothing_is_saved_when_an_installment_fails(): void
    {
        VariableExpense::creating(function (VariableExpense $expense): void {
            if ($expense->current_installment === 3) {
                throw new RuntimeException('falha na terceira parcela');
            }
        });

        try {
            $this->create(['installments' => 5]);

            $this->fail('A criação deveria ter falhado.');
        } catch (RuntimeException $exception) {
            $this->assertSame('falha na terceira parcela', $exception->getMessage());
        }

        $this->assertSame(0, VariableExpense::count());
    }
}
