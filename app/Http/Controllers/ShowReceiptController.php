<?php

namespace App\Http\Controllers;

use App\Models\FixedExpense;
use App\Models\VariableExpense;
use App\Support\Receipts;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowReceiptController extends Controller
{
    public const MODELS = [
        'fixed_expenses' => FixedExpense::class,
        'variable_expenses' => VariableExpense::class,
    ];

    public function __invoke(string $type, int $expense): StreamedResponse
    {
        $path = self::MODELS[$type]::query()->findOrFail($expense)->receipt_path;

        abort_unless(filled($path) && Receipts::mimeType($path) !== null && Receipts::disk()->exists($path), 404);

        return Receipts::disk()->response(
            $path,
            'comprovante.'.pathinfo($path, PATHINFO_EXTENSION),
            [
                'Content-Type' => Receipts::mimeType($path),
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-cache',
            ],
        );
    }
}
