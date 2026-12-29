<?php

namespace App\Spreadsheets\Imports;

use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\FormFields;
use App\Models\FixedExpenseTemplate;
use App\Models\User;
use App\Spreadsheets\CellValue;
use App\Spreadsheets\SpreadsheetColumn;
use App\Spreadsheets\SpreadsheetRow;
use Closure;

class FixedExpenseTemplateImporter extends SpreadsheetImporter
{
    public function columns(): array
    {
        return [
            'name' => new SpreadsheetColumn('Nome', required: true, aliases: ['Conta'], hint: self::NAME_HINT),
            'category' => new SpreadsheetColumn('Categoria', required: true, hint: self::CATEGORY_HINT),
            'amount' => new SpreadsheetColumn('Valor', required: true, hint: self::AMOUNT_HINT),
            'due_day' => new SpreadsheetColumn(
                'Dia do vencimento',
                required: true,
                aliases: ['Dia de vencimento', 'Vencimento', 'Dia'],
                hint: 'Dia do mês em que a conta vence, de 1 a 31.',
            ),
            'active' => new SpreadsheetColumn(
                'Ativo',
                aliases: ['Ativa'],
                hint: 'Sim ou Não. Vazio: Sim. Só os ativos geram as contas de cada mês.',
            ),
        ];
    }

    protected function exampleRows(): array
    {
        return [
            ['Nome' => 'Aluguel', 'Categoria' => 'Moradia', 'Valor' => 1500.0, 'Dia do vencimento' => 5, 'Ativo' => 'Sim'],
            ['Nome' => 'Internet', 'Categoria' => 'Moradia', 'Valor' => 119.9, 'Dia do vencimento' => 20, 'Ativo' => 'Sim'],
        ];
    }

    protected function parse(SpreadsheetRow $row): array
    {
        return [
            'name' => $row->text('name'),
            'category' => $row->text('category'),
            'amount' => $row->amount('amount', 0.01, FormFields::MAX_AMOUNT),
            'due_day' => $row->day('due_day'),
            'active' => $row->boolean('active') ?? true,
        ];
    }

    protected function save(User $user, array $records, Closure $categoryId, bool $importDuplicates): array
    {
        $existing = $importDuplicates ? [] : FixedExpenseTemplate::query()
            ->whereBelongsTo($user)
            ->get()
            ->countBy(fn (FixedExpenseTemplate $template): string => self::duplicateKey($template))
            ->all();
        $created = 0;
        $skipped = [];

        foreach ($records as $record) {
            $template = new FixedExpenseTemplate([
                'user_id' => $user->id,
                'name' => $record['name'],
                'amount' => $record['amount'],
                'due_day' => $record['due_day'],
                'active' => $record['active'],
                'status' => ExpenseStatus::Pending,
            ]);
            $key = self::duplicateKey($template);

            if (($existing[$key] ?? 0) > 0) {
                $existing[$key]--;
                $skipped[] = "{$template->name} (dia {$template->due_day})";

                continue;
            }

            $template->category_id = $categoryId($record['category']);
            $template->save();
            $created++;
        }

        return [$created, $skipped];
    }

    protected function recordsLabel(int $count): string
    {
        return match ($count) {
            0 => 'Nenhum gasto fixo importado',
            1 => '1 gasto fixo importado',
            default => "{$count} gastos fixos importados",
        };
    }

    private static function duplicateKey(FixedExpenseTemplate $template): string
    {
        return implode('|', [CellValue::normalized($template->name), $template->amount, $template->due_day]);
    }
}
