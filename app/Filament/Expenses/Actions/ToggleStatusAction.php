<?php

namespace App\Filament\Expenses\Actions;

use App\Enums\ExpenseStatus;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Botão de linha que mostra o status atual da conta e alterna para o
 * próximo (ExpenseStatus::toggled) ao ser clicado.
 */
class ToggleStatusAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'toggle_status';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(fn (Model $record): string => self::statusOf($record)->getLabel());
        $this->color(fn (Model $record): string => self::statusOf($record)->getColor());
        $this->icon(fn (Model $record) => self::statusOf($record)->getIcon());
        $this->button();

        $this->action(function (Model $record): void {
            $record->update(['status' => self::statusOf($record)->toggled()]);
        });
    }

    private static function statusOf(Model $record): ExpenseStatus
    {
        return $record->getAttribute('status');
    }
}
