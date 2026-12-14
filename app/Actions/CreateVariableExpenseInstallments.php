<?php

namespace App\Actions;

use App\Enums\DueMonthly;
use App\Models\VariableExpense;
use Illuminate\Support\Facades\DB;

class CreateVariableExpenseInstallments
{
    /**
     * Cria a conta variável e, quando parcelada, uma linha por parcela nos
     * meses seguintes, virando o ano quando preciso.
     *
     * O valor informado é o de cada parcela. Todas as parcelas compartilham o
     * installment_group_id, que é o id da primeira.
     *
     * @param  array<string, mixed>  $data  atributos da conta; month como DueMonthly ou o valor do enum
     * @return VariableExpense a primeira parcela
     */
    public function handle(array $data): VariableExpense
    {
        $installments = max(1, (int) ($data['installments'] ?? 1));
        $firstMonth = $data['month'] instanceof DueMonthly
            ? $data['month']
            : DueMonthly::from($data['month']);
        $firstYear = (int) $data['year'];

        return DB::transaction(function () use ($data, $installments, $firstMonth, $firstYear): VariableExpense {
            $first = null;

            for ($index = 0; $index < $installments; $index++) {
                $monthsFromJanuary = $firstMonth->number() - 1 + $index;

                $installment = VariableExpense::create([
                    ...$data,
                    'installments' => $installments,
                    'current_installment' => $index + 1,
                    'installment_group_id' => $first?->getKey(),
                    'month' => DueMonthly::fromNumber($monthsFromJanuary % 12 + 1),
                    'year' => $firstYear + intdiv($monthsFromJanuary, 12),
                ]);

                if ($first === null) {
                    $installment->update(['installment_group_id' => $installment->getKey()]);

                    $first = $installment;
                }
            }

            return $first;
        });
    }
}
