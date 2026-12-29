<?php

namespace App\Filament\Expenses\Actions;

use App\Filament\Expenses\Support\FormFields;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ReceiptAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'receipt';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(fn (FixedExpense|VariableExpense $record): string => $record->hasReceipt() ? 'Ver comprovante' : 'Anexar comprovante');
        $this->tooltip(fn (FixedExpense|VariableExpense $record): string => $record->hasReceipt() ? 'Ver comprovante' : 'Anexar comprovante');
        $this->icon(fn (FixedExpense|VariableExpense $record): Heroicon => $record->hasReceipt() ? Heroicon::DocumentCheck : Heroicon::OutlinedPaperClip);
        $this->color(fn (FixedExpense|VariableExpense $record): string => $record->hasReceipt() ? 'success' : 'gray');
        $this->iconButton();

        $this->modalHeading(fn (FixedExpense|VariableExpense $record): string => "Comprovante de {$record->name}");
        $this->modalSubmitActionLabel('Salvar');
        $this->modalWidth('lg');

        $this->fillForm(fn (FixedExpense|VariableExpense $record): array => ['receipt_path' => $record->receipt_path]);
        $this->schema([FormFields::receipt()]);

        $this->action(function (array $data, FixedExpense|VariableExpense $record, ReceiptAction $action): void {
            $record->update(['receipt_path' => $data['receipt_path'] ?? null]);

            $action->successNotificationTitle(match (true) {
                ! $record->wasChanged('receipt_path') => 'Nada mudou',
                $record->hasReceipt() => 'Comprovante salvo',
                default => 'Comprovante removido',
            });
            $action->success();
        });
    }
}
