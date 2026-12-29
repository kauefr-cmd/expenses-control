<?php

namespace App\Filament\Expenses\Actions;

use App\Spreadsheets\ImportResult;
use App\Spreadsheets\Imports\SpreadsheetImporter;
use App\Spreadsheets\SpreadsheetColumn;
use App\Spreadsheets\SpreadsheetFormat;
use App\Spreadsheets\SpreadsheetImportException;
use App\Spreadsheets\SpreadsheetReader;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportSpreadsheetAction extends Action
{
    private const SHOWN_LINES = 10;

    /** @var class-string<SpreadsheetImporter> */
    private string $importer;

    private string $templateFileName = 'modelo';

    private ?string $afterImportHint = null;

    public static function getDefaultName(): ?string
    {
        return 'import_spreadsheet';
    }

    /**
     * @param  class-string<SpreadsheetImporter>  $importer
     */
    public function importer(string $importer): static
    {
        $this->importer = $importer;

        return $this;
    }

    public function templateFileName(string $name): static
    {
        $this->templateFileName = $name;

        return $this;
    }

    public function afterImportHint(?string $hint): static
    {
        $this->afterImportHint = $hint;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Importar');
        $this->icon(Heroicon::OutlinedArrowUpTray);
        $this->color('gray');

        $this->modalHeading('Importar planilha');
        $this->modalDescription(fn (): string => $this->columnsDescription());
        $this->modalSubmitActionLabel('Importar');
        $this->modalWidth('lg');

        $this->schema([
            Callout::make('Baixe o modelo para ver o formato')
                ->key('template')
                ->description('Ele já vem com as colunas e exemplos. A aba "Como preencher" explica o que cada coluna aceita.')
                ->info()
                ->actions([
                    Action::make('download_template')
                        ->label('Baixar modelo')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('info')
                        ->action(fn (): StreamedResponse => response()->streamDownload(
                            function (): void {
                                echo app($this->importer)->template();
                            },
                            $this->templateFileName.'.xlsx',
                            ['Content-Type' => SpreadsheetFormat::Xlsx->mimeType()],
                        )),
                ]),
            FileUpload::make('file')
                ->label('Arquivo .xlsx ou .csv, até 1 MB')
                ->storeFiles(false)
                ->maxSize(SpreadsheetReader::MAX_FILE_KILOBYTES)
                ->rule('extensions:xlsx,csv')
                ->validationMessages(['extensions' => 'O arquivo precisa ser .xlsx ou .csv.'])
                ->required(),
            Toggle::make('import_duplicates')
                ->label('Importar também o que já existe')
                ->helperText('Desligado, linhas com o mesmo nome, valor e vencimento de algo já cadastrado são puladas.')
                ->default(false),
        ]);

        $this->action(function (array $data, HasTable $livewire): void {
            /** @var TemporaryUploadedFile $file */
            $file = $data['file'];

            try {
                $result = app($this->importer)->import(
                    auth()->user(),
                    $file->getRealPath(),
                    $file->getClientOriginalExtension(),
                    (bool) ($data['import_duplicates'] ?? false),
                );
            } catch (SpreadsheetImportException $exception) {
                $this->notifyFailure($exception->errors);

                return;
            } finally {
                $file->delete();
            }

            $livewire->resetTable();

            $this->notifyResult($result);
        });
    }

    private function notifyResult(ImportResult $result): void
    {
        $notification = Notification::make()->title(app($this->importer)->summary($result));
        $hint = $result->records > 0 ? $this->afterImportHint : null;

        if ($result->skipped === []) {
            $notification->success()->body($hint)->send();

            return;
        }

        $count = count($result->skipped);

        $notification
            ->warning()
            ->body(implode('<br>', array_filter([
                $count === 1 ? 'Já existia e não foi importado:' : "Já existiam e não foram importados ({$count}):",
                ...$this->shownLines($result->skipped, 'E mais 1.', 'E mais %d.'),
                $hint,
            ])))
            ->persistent()
            ->send();
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function shownLines(array $lines, string $oneMore, string $manyMore): array
    {
        $shown = array_map(e(...), array_slice($lines, 0, self::SHOWN_LINES));
        $hidden = count($lines) - count($shown);

        if ($hidden > 0) {
            $shown[] = $hidden === 1 ? $oneMore : sprintf($manyMore, $hidden);
        }

        return $shown;
    }

    private function columnsDescription(): string
    {
        $columns = app($this->importer)->columns();
        $labels = fn (bool $required): string => collect($columns)
            ->filter(fn (SpreadsheetColumn $column): bool => $column->required === $required)
            ->map(fn (SpreadsheetColumn $column): string => $column->label)
            ->join(', ', ' e ');

        return "Colunas obrigatórias: {$labels(true)}. Opcionais: {$labels(false)}. "
            .'Categorias que não existirem são criadas. Se alguma linha tiver erro, nada é importado.';
    }

    /**
     * @param  list<string>  $errors
     */
    private function notifyFailure(array $errors): void
    {
        Notification::make()
            ->danger()
            ->title('Nada foi importado')
            ->body(implode('<br>', $this->shownLines($errors, 'E mais 1 erro.', 'E mais %d erros.')))
            ->persistent()
            ->send();
    }
}
