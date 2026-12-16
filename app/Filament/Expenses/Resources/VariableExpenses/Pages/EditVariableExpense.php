<?php

namespace App\Filament\Expenses\Resources\VariableExpenses\Pages;

use App\Actions\ApplyChangesToOtherInstallments;
use App\Filament\Expenses\Actions\DeleteInstallmentGroupAction;
use App\Filament\Expenses\Resources\VariableExpenses\VariableExpenseResource;
use App\Models\VariableExpense;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVariableExpense extends EditRecord
{
    protected static string $resource = VariableExpenseResource::class;

    private int $updatedInstallments = 0;

    protected function getHeaderActions(): array
    {
        return [
            DeleteInstallmentGroupAction::make()
                ->successRedirectUrl($this->getResource()::getUrl('index')),
            DeleteAction::make()
                ->label(fn (VariableExpense $record): string => $record->installments > 1 ? 'Excluir parcela' : 'Excluir'),
        ];
    }

    protected function afterSave(): void
    {
        if (! ($this->data['apply_to_other_installments'] ?? false)) {
            return;
        }

        $this->updatedInstallments = app(ApplyChangesToOtherInstallments::class)->handle($this->getRecord());
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return match ($this->updatedInstallments) {
            0 => parent::getSavedNotificationTitle(),
            1 => 'Salvo, também na outra parcela',
            default => "Salvo, também nas outras {$this->updatedInstallments} parcelas",
        };
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
