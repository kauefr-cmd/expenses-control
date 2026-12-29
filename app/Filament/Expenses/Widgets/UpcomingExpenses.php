<?php

namespace App\Filament\Expenses\Widgets;

use App\Enums\ExpenseStatus;
use App\Filament\Expenses\Support\ExpenseColumns;
use App\Filament\Expenses\Support\Money;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use App\Services\ExpenseSummaryService;
use Filament\Actions\Action;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingExpenses extends TableWidget
{
    public const DAYS = 7;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Próximos vencimentos')
            ->description('Contas atrasadas e as que vencem nos próximos '.self::DAYS.' dias')
            ->records(fn (): array => $this->upcomingRecords())
            ->columns([
                TextColumn::make('due_date')
                    ->label('Vencimento')
                    ->date('d/m/Y')
                    ->color(fn (array $record): ?string => ExpenseColumns::dueColor($record['expense']))
                    ->description(fn (array $record): ?string => ExpenseColumns::dueDescription($record['expense'])),

                TextColumn::make('name')
                    ->label('Conta')
                    ->description(fn (array $record): string => $record['kind']),

                TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color(fn (array $record): array => Color::hex($record['category_color']))
                    ->visibleFrom('md'),

                TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL'),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Pagar')
                    ->icon(ExpenseStatus::Paid->getIcon())
                    ->color(ExpenseStatus::Paid->getColor())
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading(fn (array $record): string => "Marcar \"{$record['name']}\" como paga?")
                    ->modalDescription(fn (array $record): string => Money::format((float) $record['amount'])
                        .', vencimento em '.$record['due_date']->format('d/m/Y'))
                    ->modalSubmitActionLabel('Marcar como paga')
                    ->successNotificationTitle('Conta marcada como paga')
                    ->action(function (array $record): void {
                        $record['expense']->update(['status' => ExpenseStatus::Paid]);
                        $this->flushCachedTableRecords();
                    }),
            ])
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('Nada a pagar nos próximos '.self::DAYS.' dias')
            ->emptyStateDescription('Nenhuma conta atrasada ou com vencimento próximo.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function upcomingRecords(): array
    {
        return app(ExpenseSummaryService::class)
            ->unpaidDueUntil(today()->addDays(self::DAYS))
            ->mapWithKeys(fn (FixedExpense|VariableExpense $expense): array => [
                self::recordKey($expense) => [
                    'expense' => $expense,
                    'due_date' => $expense->dueDate(),
                    'name' => $expense->name,
                    'kind' => self::kind($expense),
                    'category' => $expense->category->name,
                    'category_color' => $expense->category->color,
                    'amount' => $expense->amount,
                ],
            ])
            ->all();
    }

    private static function kind(FixedExpense|VariableExpense $expense): string
    {
        if ($expense instanceof FixedExpense) {
            return 'Conta fixa';
        }

        return $expense->installments > 1
            ? "Conta variável, parcela {$expense->current_installment} de {$expense->installments}"
            : 'Conta variável';
    }

    public static function recordKey(FixedExpense|VariableExpense $expense): string
    {
        return ($expense instanceof FixedExpense ? 'fixed' : 'variable').'-'.$expense->getKey();
    }
}
