<?php

namespace Database\Seeders;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\CategoryColors;
use App\Models\Category;
use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\MonthlyBudget;
use App\Models\User;
use App\Models\VariableExpense;
use Illuminate\Database\Seeder;
use RuntimeException;

class ExpensesSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->orderBy('id')->first()
            ?? throw new RuntimeException('Nenhum usuário cadastrado. Crie um com "php artisan make:filament-user" (ou rode "php artisan db:seed" para criar o usuário de teste) e rode este seeder de novo.');

        $owner = ['user_id' => $user->id];

        // Categorias
        $categories = collect([
            'Moradia', 'Alimentação', 'Transporte',
            'Saúde', 'Lazer', 'Educação',
        ])->map(fn ($name, $index) => Category::create([...$owner, 'name' => $name, 'color' => CategoryColors::forIndex($index)]));

        foreach ([DueMonthly::February, DueMonthly::March, DueMonthly::April] as $month) {
            MonthlyBudget::create([
                ...$owner,
                'month' => $month,
                'year' => 2026,
                'budget_amount' => 5000.00,
            ]);
        }

        $templates = [
            ['name' => 'Aluguel',    'amount' => 1200.00, 'due_day' => 10, 'category' => 'Moradia'],
            ['name' => 'Internet',   'amount' => 120.00,  'due_day' => 15, 'category' => 'Moradia'],
            ['name' => 'Academia',   'amount' => 100.00,  'due_day' => 5,  'category' => 'Saúde'],
            ['name' => 'Spotify',    'amount' => 22.00,   'due_day' => 20, 'category' => 'Lazer'],
            ['name' => 'Curso PHP',  'amount' => 150.00,  'due_day' => 1,  'category' => 'Educação'],
        ];

        foreach ($templates as $t) {
            FixedExpenseTemplate::create([
                ...$owner,
                'name' => $t['name'],
                'amount' => $t['amount'],
                'due_day' => $t['due_day'],
                'category_id' => $categories->firstWhere('name', $t['category'])->id,
                'active' => true,
                'status' => ExpenseStatus::Pending,
            ]);
        }

        foreach ([DueMonthly::February, DueMonthly::March, DueMonthly::April] as $month) {
            foreach (FixedExpenseTemplate::all() as $template) {
                FixedExpense::create([
                    ...$owner,
                    'fixed_expense_template_id' => $template->id,
                    'name' => $template->name,
                    'amount' => $template->amount,
                    'category_id' => $template->category_id,
                    'due_day' => $template->due_day,
                    'month' => $month,
                    'year' => 2026,
                    'active' => true,
                    'status' => $month !== DueMonthly::April ? ExpenseStatus::Paid : ExpenseStatus::Pending,
                ]);
            }
        }

        $variableExpenses = [
            ['name' => 'Mercado',         'amount' => 450.00, 'due_day' => 5,  'category' => 'Alimentação', 'month' => DueMonthly::April],
            ['name' => 'Fatura Nubank',   'amount' => 780.00, 'due_day' => 10, 'category' => 'Lazer',       'month' => DueMonthly::April],
            ['name' => 'Consulta médica', 'amount' => 200.00, 'due_day' => 8,  'category' => 'Saúde',       'month' => DueMonthly::April],
            ['name' => 'Mercado',         'amount' => 380.00, 'due_day' => 3,  'category' => 'Alimentação', 'month' => DueMonthly::March],
            ['name' => 'Fatura Nubank',   'amount' => 650.00, 'due_day' => 10, 'category' => 'Lazer',       'month' => DueMonthly::March],
            ['name' => 'Mercado',         'amount' => 420.00, 'due_day' => 4,  'category' => 'Alimentação', 'month' => DueMonthly::February],
        ];

        foreach ($variableExpenses as $v) {
            VariableExpense::create([
                ...$owner,
                'name' => $v['name'],
                'amount' => $v['amount'],
                'due_day' => $v['due_day'],
                'category_id' => $categories->firstWhere('name', $v['category'])->id,
                'month' => $v['month'],
                'year' => 2026,
                'installments' => 1,
                'current_installment' => 1,
                'status' => $v['month'] !== DueMonthly::April ? ExpenseStatus::Paid : ExpenseStatus::Pending,
            ]);
        }
    }
}
