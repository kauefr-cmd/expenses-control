<?php

namespace App\Filament\Expenses\Actions;

use App\Enums\ExpenseStatus;
use Filament\Actions\BulkAction;

class MarkAsPaidBulkAction extends BulkAction
{
    public static function getDefaultName(): ?string
    {
        return 'mark_as_paid';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Marcar como pagas');
        $this->icon(ExpenseStatus::Paid->getIcon());
        $this->color(ExpenseStatus::Paid->getColor());

        $this->requiresConfirmation();
        $this->modalHeading('Marcar as contas selecionadas como pagas?');
        $this->modalSubmitActionLabel('Marcar como pagas');

        $this->fetchSelectedRecords(false);
        $this->deselectRecordsAfterCompletion();

        $this->action(function (MarkAsPaidBulkAction $action): void {
            $updated = $action->getSelectedRecordsQuery()
                ->reorder()
                ->where('status', '!=', ExpenseStatus::Paid)
                ->update(['status' => ExpenseStatus::Paid, 'paid_at' => today()]);

            $action->successNotificationTitle(match ($updated) {
                0 => 'As contas selecionadas já estavam pagas',
                1 => '1 conta marcada como paga',
                default => "{$updated} contas marcadas como pagas",
            });
        });
    }
}
