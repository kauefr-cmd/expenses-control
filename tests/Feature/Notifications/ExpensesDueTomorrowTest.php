<?php

namespace Tests\Feature\Notifications;

use App\Actions\CreateVariableExpenseInstallments;
use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\User;
use App\Notifications\ExpensesDueTomorrow;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpensesDueTomorrowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 5, 20));
    }

    public function test_the_email_lists_each_expense_with_its_category_installment_and_total(): void
    {
        $user = User::factory()->create(['name' => 'Ana Souza']);
        $this->actingAs($user);

        $rent = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create([
            'name' => 'Aluguel',
            'amount' => 1200,
            'due_day' => 21,
            'category_id' => Category::factory()->create(['name' => 'Moradia'])->id,
        ]);
        $notebook = app(CreateVariableExpenseInstallments::class)->handle([
            'name' => 'Notebook',
            'amount' => 350.5,
            'category_id' => Category::factory()->create(['name' => 'Lazer'])->id,
            'due_day' => 21,
            'month' => DueMonthly::March,
            'year' => 2026,
            'status' => ExpenseStatus::Pending,
            'installments' => 10,
        ]);
        $mayInstallment = $notebook->installmentGroup()->where('current_installment', 3)->sole();

        $mail = (new ExpensesDueTomorrow(CarbonImmutable::parse('2026-05-21'), collect([$rent, $mayInstallment])))->toMail($user);

        $this->assertSame('2 contas vencem amanhã (21/05)', $mail->subject);
        $this->assertSame('Olá, Ana!', $mail->greeting);
        $this->assertSame('Abrir o Finance Control', $mail->actionText);
        $this->assertSame(Filament::getPanel('expenses')->getUrl(), $mail->actionUrl);

        $html = (string) $mail->render();

        $this->assertStringContainsString('Estas contas vencem amanhã, 21/05/2026:', $html);
        $this->assertSame([
            'Estas contas vencem amanhã, 21/05/2026:',
            '• Aluguel (Moradia): R$ 1.200,00',
            '• Notebook (Lazer, parcela 3 de 10): R$ 350,50',
            'Total: R$ 1.550,50',
        ], $mail->introLines);
        $this->assertStringContainsString('• Notebook (Lazer, parcela 3 de 10): R$ 350,50', $html);
    }

    public function test_the_subject_and_text_are_in_the_singular_for_one_expense(): void
    {
        $user = User::factory()->create(['name' => 'Bruno']);
        $expense = FixedExpense::factory()->forPeriod(DueMonthly::May, 2026)->create(['user_id' => $user->id, 'due_day' => 21]);

        $mail = (new ExpensesDueTomorrow(CarbonImmutable::parse('2026-05-21'), collect([$expense])))->toMail($user);

        $this->assertSame('Uma conta vence amanhã (21/05)', $mail->subject);
        $this->assertSame('Olá, Bruno!', $mail->greeting);
        $this->assertStringContainsString('Esta conta vence amanhã, 21/05/2026:', (string) $mail->render());
    }
}
