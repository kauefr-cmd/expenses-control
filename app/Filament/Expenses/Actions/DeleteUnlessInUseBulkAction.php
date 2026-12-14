<?php

namespace App\Filament\Expenses\Actions;

use App\Models\Contracts\CanBeInUse;
use Closure;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Model;

class DeleteUnlessInUseBulkAction extends DeleteBulkAction
{
    protected string|Closure $inUseMessage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inUseMessage = fn (int $count): string => $count === 1
            ? '1 registro está em uso e não foi excluído.'
            : "{$count} registros estão em uso e não foram excluídos.";

        $this->using(function (DeleteUnlessInUseBulkAction $action, iterable $records): void {
            /** @var Model $record */
            foreach ($records as $record) {
                if ($record instanceof CanBeInUse && $record->isInUse()) {
                    $action->reportBulkProcessingFailure('in_use', message: $action->inUseMessage);

                    continue;
                }

                $record->delete() || $action->reportBulkProcessingFailure();
            }
        });
    }

    public function inUseMessage(string|Closure $message): static
    {
        $this->inUseMessage = $message;

        return $this;
    }
}
