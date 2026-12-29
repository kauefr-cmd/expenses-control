<?php

namespace App\Models\Concerns;

use App\Support\Receipts;
use Illuminate\Support\Facades\DB;

trait HasReceipt
{
    protected static function bootHasReceipt(): void
    {
        static::updated(function (self $expense): void {
            if ($expense->wasChanged('receipt_path')) {
                self::deleteReceipt($expense->getOriginal('receipt_path'));
            }
        });

        static::deleted(function (self $expense): void {
            self::deleteReceipt($expense->receipt_path);
        });
    }

    public function hasReceipt(): bool
    {
        return filled($this->receipt_path);
    }

    public function receiptUrl(): string
    {
        return route('filament.expenses.receipts.show', [
            'type' => $this->getTable(),
            'expense' => $this->getKey(),
        ]);
    }

    private static function deleteReceipt(?string $path): void
    {
        if (filled($path)) {
            DB::afterCommit(fn (): bool => Receipts::disk()->delete($path));
        }
    }
}
