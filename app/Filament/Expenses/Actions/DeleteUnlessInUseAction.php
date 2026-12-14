<?php

namespace App\Filament\Expenses\Actions;

use App\Models\Contracts\CanBeInUse;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

class DeleteUnlessInUseAction extends DeleteAction
{
    protected string|Closure $inUseMessage = 'Este registro está em uso e não pode ser excluído.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->before(function (DeleteUnlessInUseAction $action, Model $record): void {
            if (! ($record instanceof CanBeInUse) || ! $record->isInUse()) {
                return;
            }

            Notification::make()
                ->danger()
                ->title('Não foi possível excluir')
                ->body($action->getInUseMessage())
                ->send();

            $action->cancel();
        });
    }

    public function inUseMessage(string|Closure $message): static
    {
        $this->inUseMessage = $message;

        return $this;
    }

    public function getInUseMessage(): string
    {
        return $this->evaluate($this->inUseMessage);
    }
}
