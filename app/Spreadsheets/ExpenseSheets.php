<?php

namespace App\Spreadsheets;

use App\Models\FixedExpense;
use App\Models\FixedExpenseTemplate;
use App\Models\VariableExpense;

final class ExpenseSheets
{
    public static function fixedExpenses(): array
    {
        return [
            'Nome' => fn (FixedExpense $expense): string => $expense->name,
            'Categoria' => fn (FixedExpense $expense): ?string => $expense->category?->name,
            'Valor' => fn (FixedExpense $expense): float => (float) $expense->amount,
            'Vencimento' => fn (FixedExpense $expense) => $expense->dueDate(),
            'Status' => fn (FixedExpense $expense): string => $expense->status->getLabel(),
            'Pago em' => fn (FixedExpense $expense) => $expense->paid_at,
        ];
    }

    public static function variableExpenses(): array
    {
        return [
            'Nome' => fn (VariableExpense $expense): string => $expense->name,
            'Categoria' => fn (VariableExpense $expense): ?string => $expense->category?->name,
            'Valor' => fn (VariableExpense $expense): float => (float) $expense->amount,
            'Vencimento' => fn (VariableExpense $expense) => $expense->dueDate(),
            'Status' => fn (VariableExpense $expense): string => $expense->status->getLabel(),
            'Pago em' => fn (VariableExpense $expense) => $expense->paid_at,
            'Parcela' => fn (VariableExpense $expense): ?string => $expense->installments > 1
                ? "{$expense->current_installment}/{$expense->installments}"
                : null,
            'Descrição' => fn (VariableExpense $expense): ?string => $expense->description,
        ];
    }

    public static function fixedExpenseTemplates(): array
    {
        return [
            'Nome' => fn (FixedExpenseTemplate $template): string => $template->name,
            'Categoria' => fn (FixedExpenseTemplate $template): ?string => $template->category?->name,
            'Valor' => fn (FixedExpenseTemplate $template): float => (float) $template->amount,
            'Dia do vencimento' => fn (FixedExpenseTemplate $template): int => $template->due_day,
            'Ativo' => fn (FixedExpenseTemplate $template): string => $template->active ? 'Sim' : 'Não',
        ];
    }
}
