<?php

namespace App\Filament\Expenses\Actions;

use App\Spreadsheets\SpreadsheetFormat;
use App\Spreadsheets\SpreadsheetWriter;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSpreadsheetAction extends Action
{
    private array $sheetColumns = [];

    private string $baseFileName = 'planilha';

    public static function getDefaultName(): ?string
    {
        return 'export_spreadsheet';
    }

    public function sheetColumns(array $columns): static
    {
        $this->sheetColumns = $columns;

        return $this;
    }

    public function baseFileName(string $name): static
    {
        $this->baseFileName = $name;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Exportar');
        $this->icon(Heroicon::OutlinedArrowDownTray);
        $this->color('gray');

        $this->modalHeading('Exportar a lista');
        $this->modalDescription('Baixa as linhas que a lista está mostrando, com os filtros e a busca aplicados.');
        $this->modalSubmitActionLabel('Baixar');
        $this->modalWidth('md');

        $this->schema([
            Radio::make('format')
                ->label('Formato')
                ->options(SpreadsheetFormat::class)
                ->default(SpreadsheetFormat::Xlsx->value)
                ->required(),
        ]);

        $this->action(function (array $data, HasTable $livewire): StreamedResponse {
            $format = $data['format'] instanceof SpreadsheetFormat
                ? $data['format']
                : SpreadsheetFormat::from($data['format']);

            $rows = $livewire->getFilteredSortedTableQuery()
                ->with('category')
                ->get()
                ->map(fn (Model $record): array => array_map(
                    fn (Closure $column): mixed => $column($record),
                    array_values($this->sheetColumns),
                ));

            $content = app(SpreadsheetWriter::class)->write($format, array_keys($this->sheetColumns), $rows);

            return response()->streamDownload(
                function () use ($content): void {
                    echo $content;
                },
                $this->baseFileName.'-'.today()->format('Y-m-d').'.'.$format->value,
                ['Content-Type' => $format->mimeType()],
            );
        });
    }
}
