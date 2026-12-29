<?php

namespace App\Filament\Expenses\Support;

use App\Enums\ExpenseStatus;
use App\Models\FixedExpense;
use App\Models\VariableExpense;
use App\Support\Receipts;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Campos repetidos nos formulários do painel, com as mesmas regras de
 * validação em todos eles.
 */
final class FormFields
{
    /**
     * Maior valor que cabe nas colunas decimal(10, 2).
     */
    public const MAX_AMOUNT = 99_999_999.99;

    public const MIN_YEAR = 2000;

    public const MAX_YEAR = 2100;

    public static function name(): TextInput
    {
        return TextInput::make('name')
            ->label('Nome')
            ->required()
            ->maxLength(255);
    }

    public static function money(string $name = 'amount', string $label = 'Valor', float $minValue = 0.01): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->required()
            ->numeric()
            ->minValue($minValue)
            ->maxValue(self::MAX_AMOUNT)
            ->prefix('R$');
    }

    public static function dueDay(): TextInput
    {
        return TextInput::make('due_day')
            ->label('Dia do vencimento')
            ->required()
            ->integer()
            ->minValue(1)
            ->maxValue(31);
    }

    public static function year(): TextInput
    {
        return TextInput::make('year')
            ->label('Ano')
            ->required()
            ->integer()
            ->minValue(self::MIN_YEAR)
            ->maxValue(self::MAX_YEAR)
            ->default(now()->year);
    }

    public static function status(): Select
    {
        return Select::make('status')
            ->label('Status')
            ->options(ExpenseStatus::class)
            ->default(ExpenseStatus::Pending)
            ->required()
            ->live()
            ->afterStateUpdated(fn (mixed $state, Set $set) => $set('paid_at', self::isPaid($state) ? today()->toDateString() : null));
    }

    public static function paidAt(): DatePicker
    {
        return DatePicker::make('paid_at')
            ->label('Pago em')
            ->native(false)
            ->displayFormat('d/m/Y')
            ->maxDate(fn (): string => today()->endOfDay()->toDateTimeString())
            ->visible(fn (Get $get): bool => self::isPaid($get('status')));
    }

    public static function receipt(): FileUpload
    {
        return FileUpload::make('receipt_path')
            ->label('Comprovante de pagamento')
            ->helperText(fn (FixedExpense|VariableExpense|null $record): string => $record?->hasReceipt()
                ? 'Para trocar, remova este no X e escolha outro.'
                : 'Opcional. Foto ou PDF, até 10 MB. Só você consegue abrir.')
            ->extraInputAttributes(['data-allow-replace' => 'false'])
            ->disk(Receipts::DISK)
            ->visibility('private')
            ->directory(fn (): string => Receipts::DIRECTORY.'/'.auth()->id())
            ->acceptedFileTypes(array_values(Receipts::TYPES))
            ->validationMessages(['mimetypes' => 'O comprovante precisa ser JPG, PNG, WebP ou PDF.'])
            ->maxSize(Receipts::MAX_KILOBYTES)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1600')
            ->automaticallyResizeImagesToHeight('1600')
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->preventFilePathTampering()
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::ulid().'.'.Receipts::extension($file->getMimeType()))
            ->getUploadedFileUsing(fn (string $file, FixedExpense|VariableExpense|null $record): ?array => $record === null || ! Receipts::disk()->exists($file) ? null : [
                'name' => 'comprovante.'.pathinfo($file, PATHINFO_EXTENSION),
                'size' => Receipts::disk()->size($file),
                'type' => Receipts::mimeType($file),
                'url' => $record->receiptUrl(),
            ])
            ->openable()
            ->downloadable()
            ->columnSpanFull();
    }

    private static function isPaid(mixed $status): bool
    {
        return $status === ExpenseStatus::Paid || $status === ExpenseStatus::Paid->value;
    }
}
