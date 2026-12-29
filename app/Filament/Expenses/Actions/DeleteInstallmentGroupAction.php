<?php

namespace App\Filament\Expenses\Actions;

use App\Models\VariableExpense;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class DeleteInstallmentGroupAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'delete_installment_group';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Excluir compra');
        $this->icon(Heroicon::OutlinedArchiveBoxXMark);
        $this->color('danger');

        $this->visible(fn (VariableExpense $record): bool => $record->installments > 1);

        $this->requiresConfirmation();
        $this->modalHeading(fn (VariableExpense $record): string => "Excluir a compra \"{$record->name}\"?");
        $this->modalDescription(fn (VariableExpense $record): string => 'As '.$record->installmentGroup()->count().' parcelas desta compra serão excluídas, inclusive as já pagas.');
        $this->modalSubmitActionLabel('Excluir compra');

        $this->action(function (VariableExpense $record, DeleteInstallmentGroupAction $action): void {
            $deleted = DB::transaction(fn (): int => $record->installmentGroup()
                ->get()
                ->each(fn (VariableExpense $installment): ?bool => $installment->delete())
                ->count());

            $action->successNotificationTitle("Compra excluída: {$deleted} parcelas");
        });
    }
}
