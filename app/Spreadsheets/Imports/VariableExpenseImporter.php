<?php

namespace App\Spreadsheets\Imports;

use App\Enums\DueMonthly;
use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\FormFields;
use App\Models\User;
use App\Models\VariableExpense;
use App\Spreadsheets\CellValue;
use App\Spreadsheets\SpreadsheetColumn;
use App\Spreadsheets\SpreadsheetImportException;
use App\Spreadsheets\SpreadsheetRow;
use Closure;

class VariableExpenseImporter extends SpreadsheetImporter
{
    public const MAX_INSTALLMENTS = 60;

    public const MAX_CREATED = 5000;

    public function columns(): array
    {
        return [
            'name' => new SpreadsheetColumn('Nome', required: true, aliases: ['Conta'], hint: self::NAME_HINT),
            'category' => new SpreadsheetColumn('Categoria', required: true, hint: self::CATEGORY_HINT),
            'amount' => new SpreadsheetColumn('Valor', required: true, hint: self::AMOUNT_HINT),
            'due' => new SpreadsheetColumn(
                'Vencimento',
                required: true,
                aliases: ['Data de vencimento', 'Data'],
                hint: 'Data completa no formato dd/mm/aaaa, por exemplo 10/05/2026, ou uma data do Excel.',
            ),
            'status' => new SpreadsheetColumn(
                'Status',
                aliases: ['Situação'],
                hint: 'Pendente, Pago ou Atrasado. Vazio: Pendente, ou Pago se "Pago em" estiver preenchido.',
            ),
            'paid_at' => new SpreadsheetColumn(
                'Pago em',
                aliases: ['Data de pagamento'],
                hint: 'Data do pagamento, dd/mm/aaaa, até hoje. Vazio com status Pago: a data da importação.',
            ),
            'installment' => new SpreadsheetColumn(
                'Parcela',
                aliases: ['Parcelas'],
                hint: 'Parcela atual e total, como 3/10: cria as parcelas 3 a 10, uma por mês, até 60. Vazio: conta sem parcelas.',
            ),
            'description' => new SpreadsheetColumn(
                'Descrição',
                aliases: ['Observação', 'Observações'],
                hint: 'Texto livre, até 5.000 caracteres.',
            ),
        ];
    }

    protected function exampleRows(): array
    {
        $month = today()->startOfMonth();

        return [
            [
                'Nome' => 'Mercado',
                'Categoria' => 'Alimentação',
                'Valor' => 450.9,
                'Vencimento' => $month->copy()->day(10),
                'Status' => 'Pendente',
                'Pago em' => null,
                'Parcela' => null,
                'Descrição' => 'Compras do mês',
            ],
            [
                'Nome' => 'Notebook',
                'Categoria' => 'Eletrônicos',
                'Valor' => 350.0,
                'Vencimento' => $month->copy()->day(15),
                'Status' => 'Pago',
                'Pago em' => today(),
                'Parcela' => '3/10',
                'Descrição' => 'Cria as parcelas 3 a 10, uma por mês',
            ],
        ];
    }

    protected function parse(SpreadsheetRow $row): array
    {
        $name = $row->text('name');
        $category = $row->text('category');
        $amount = $row->amount('amount', 0.01, FormFields::MAX_AMOUNT);
        $due = $row->date('due', FormFields::MIN_YEAR, FormFields::MAX_YEAR);
        $status = $row->status('status');
        $paidAt = $row->date('paid_at', FormFields::MIN_YEAR, FormFields::MAX_YEAR);

        if ($paidAt?->isAfter(today())) {
            $row->fail('paid_at', 'a data de pagamento não pode estar no futuro');
        }

        [$current, $total] = $row->installment('installment', self::MAX_INSTALLMENTS) ?? [1, 1];
        $isPaid = $status === ExpenseStatus::Paid || ($status === null && $paidAt !== null);

        return [
            'name' => $name,
            'category' => $category,
            'amount' => $amount,
            'due_day' => $due?->day,
            'period' => $due === null ? null : $due->year * 12 + $due->month - 1,
            'status' => $isPaid ? ExpenseStatus::Paid : ExpenseStatus::Pending,
            'paid_at' => $isPaid ? $paidAt : null,
            'current' => $current,
            'total' => $total,
            'description' => $row->text('description', 5000),
        ];
    }

    protected function save(User $user, array $records, Closure $categoryId, bool $importDuplicates): array
    {
        $purchases = $this->purchases($records);
        $total = array_sum(array_map(fn (array $purchase): int => $purchase['total'] - $purchase['from'] + 1, $purchases));

        if ($total > self::MAX_CREATED) {
            throw new SpreadsheetImportException([
                'A planilha geraria '.number_format($total, 0, ',', '.').' contas com as parcelas; o limite é '.number_format(self::MAX_CREATED, 0, ',', '.').' por importação.',
            ]);
        }

        $existing = $importDuplicates ? [] : VariableExpense::query()
            ->whereBelongsTo($user)
            ->orderBy('id')
            ->get()
            ->groupBy(fn (VariableExpense $expense): string => self::duplicateKey($expense))
            ->map->all()
            ->all();
        $created = 0;
        $skipped = [];

        foreach ($purchases as $purchase) {
            $groupId = null;
            $missing = [];

            for ($number = $purchase['from']; $number <= $purchase['total']; $number++) {
                $record = $purchase['rows'][$number] ?? null;
                $base = $record ?? $purchase['rows'][$purchase['from']];
                $period = $purchase['period'] + $number - $purchase['from'];

                $expense = new VariableExpense([
                    'user_id' => $user->id,
                    'name' => $base['name'],
                    'amount' => $base['amount'],
                    'due_day' => $base['due_day'],
                    'description' => $base['description'],
                    'month' => DueMonthly::fromNumber($period % 12 + 1),
                    'year' => intdiv($period, 12),
                    'status' => $record['status'] ?? ExpenseStatus::Pending,
                    'paid_at' => $record['paid_at'] ?? null,
                    'installments' => $purchase['total'],
                    'current_installment' => $number,
                ]);
                $key = self::duplicateKey($expense);

                if (! empty($existing[$key])) {
                    $duplicate = array_shift($existing[$key]);
                    $groupId ??= $duplicate->installment_group_id;
                    $skipped[] = "{$expense->name} ({$expense->dueDate()->format('d/m/Y')})";

                    continue;
                }

                $missing[] = [$expense, $base['category']];
            }

            foreach ($missing as [$expense, $category]) {
                $expense->category_id = $categoryId($category);
                $expense->installment_group_id = $groupId;
                $expense->save();
                $created++;

                if ($groupId === null) {
                    $groupId = $expense->id;
                    $expense->update(['installment_group_id' => $groupId]);
                }
            }
        }

        return [$created, $skipped];
    }

    protected function recordsLabel(int $count): string
    {
        return match ($count) {
            0 => 'Nenhuma conta importada',
            1 => '1 conta importada',
            default => "{$count} contas importadas",
        };
    }

    private static function duplicateKey(VariableExpense $expense): string
    {
        return implode('|', [
            CellValue::normalized($expense->name),
            $expense->amount,
            $expense->dueDate()->toDateString(),
            $expense->current_installment,
            $expense->installments,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array{key: string, from: int, total: int, period: int, rows: array<int, array<string, mixed>>}>
     */
    private function purchases(array $records): array
    {
        usort($records, fn (array $a, array $b): int => $a['period'] <=> $b['period']);

        $purchases = [];

        foreach ($records as $record) {
            $key = implode('|', [
                mb_strtolower($record['name']),
                self::categoryKey($record['category']),
                $record['amount'],
                $record['total'],
            ]);

            if ($record['total'] > 1) {
                foreach ($purchases as $index => $purchase) {
                    if ($purchase['key'] === $key
                        && ! isset($purchase['rows'][$record['current']])
                        && $record['period'] - $purchase['period'] === $record['current'] - $purchase['from']) {
                        $purchases[$index]['rows'][$record['current']] = $record;

                        continue 2;
                    }
                }
            }

            $purchases[] = [
                'key' => $key,
                'from' => $record['current'],
                'total' => $record['total'],
                'period' => $record['period'],
                'rows' => [$record['current'] => $record],
            ];
        }

        return $purchases;
    }
}
