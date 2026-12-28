<?php

namespace App\Spreadsheets;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use ZipArchive;

final class SpreadsheetReader
{
    public const MAX_FILE_KILOBYTES = 1024;

    public const MAX_ROWS = 1000;

    private const MAX_UNCOMPRESSED_BYTES = 20 * 1024 * 1024;

    private const HEADER_SEARCH_ROWS = 10;

    /**
     * @param  array<string, SpreadsheetColumn>  $columns
     * @return list<SpreadsheetRow>
     */
    public function read(string $path, string $extension, array $columns): array
    {
        if (filesize($path) > self::MAX_FILE_KILOBYTES * 1024) {
            throw new SpreadsheetImportException(['O arquivo passa de 1 MB. Divida a planilha em arquivos menores.']);
        }

        $reader = match (strtolower($extension)) {
            'xlsx' => $this->xlsxReader($path),
            'csv' => $this->csvReader($path),
            default => throw new SpreadsheetImportException(['O arquivo precisa ser .xlsx ou .csv.']),
        };

        try {
            $reader->open($path);

            try {
                return $this->rows($reader, $columns);
            } finally {
                $reader->close();
            }
        } catch (OpenSpoutException) {
            throw $this->unreadable();
        }
    }

    /**
     * @param  array<string, SpreadsheetColumn>  $columns
     * @return list<SpreadsheetRow>
     */
    private function rows(ReaderInterface $reader, array $columns): array
    {
        $header = null;
        $missing = null;
        $searched = 0;
        $line = 0;
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $line++;
                $values = array_map(
                    fn (Cell $cell): mixed => $cell instanceof FormulaCell ? ($cell->getComputedValue() ?? $cell->getValue()) : $cell->getValue(),
                    $row->getCells(),
                );

                if (array_filter($values, fn (mixed $value): bool => ! CellValue::isBlank($value)) === []) {
                    continue;
                }

                if ($header === null) {
                    $header = $this->header($values, $columns);
                    $rowMissing = $this->missingColumns($values, $columns);

                    if ($missing === null || count($rowMissing) < count($missing)) {
                        $missing = $rowMissing;
                    }

                    if ($header === null && ++$searched === self::HEADER_SEARCH_ROWS) {
                        break;
                    }

                    continue;
                }

                if (count($rows) === self::MAX_ROWS) {
                    throw new SpreadsheetImportException(['A planilha passa de '.number_format(self::MAX_ROWS, 0, ',', '.').' linhas. Divida em arquivos menores.']);
                }

                $rows[] = new SpreadsheetRow(
                    $line,
                    array_map(fn (int $index): mixed => $values[$index] ?? null, $header),
                    $columns,
                );
            }

            break;
        }

        if ($header === null) {
            throw new SpreadsheetImportException([
                $missing === null
                    ? 'A planilha está vazia.'
                    : 'A planilha não tem '.(count($missing) === 1 ? 'a coluna ' : 'as colunas ').collect($missing)->join(', ', ' e ').'. Baixe o modelo para ver o formato.',
            ]);
        }

        if ($rows === []) {
            throw new SpreadsheetImportException(['A planilha não tem nenhuma linha abaixo do cabeçalho.']);
        }

        return $rows;
    }

    /**
     * @param  list<mixed>  $values
     * @param  array<string, SpreadsheetColumn>  $columns
     * @return array<string, int>|null
     */
    private function header(array $values, array $columns): ?array
    {
        $header = [];

        foreach ($columns as $field => $column) {
            foreach ($values as $index => $value) {
                if (is_string($value) && $column->matches($value)) {
                    $header[$field] = $index;

                    break;
                }
            }

            if ($column->required && ! isset($header[$field])) {
                return null;
            }
        }

        return $header;
    }

    /**
     * @param  list<mixed>  $values
     * @param  array<string, SpreadsheetColumn>  $columns
     * @return list<string>
     */
    private function missingColumns(array $values, array $columns): array
    {
        $missing = [];

        foreach ($columns as $column) {
            $found = array_filter($values, fn (mixed $value): bool => is_string($value) && $column->matches($value));

            if ($column->required && $found === []) {
                $missing[] = $column->label;
            }
        }

        return $missing;
    }

    private function xlsxReader(string $path): XlsxReader
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw $this->unreadable();
        }

        $uncompressed = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $uncompressed += (int) ($zip->statIndex($index)['size'] ?? 0);
        }

        $zip->close();

        if ($uncompressed > self::MAX_UNCOMPRESSED_BYTES) {
            throw new SpreadsheetImportException(['A planilha é grande demais. Divida em arquivos menores.']);
        }

        $options = new XlsxOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        return new XlsxReader($options);
    }

    private function csvReader(string $path): CsvReader
    {
        $content = (string) file_get_contents($path);
        $lines = array_slice(preg_split('/\r\n|\r|\n/', $content) ?: [], 0, self::HEADER_SEARCH_ROWS + 1);

        $options = new CsvOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $options->ENCODING = mb_check_encoding($content, 'UTF-8') ? 'UTF-8' : 'Windows-1252';
        $options->FIELD_DELIMITER = collect([';', ',', "\t"])
            ->sortByDesc(fn (string $delimiter): int => max(array_map(fn (string $line): int => substr_count($line, $delimiter), $lines ?: [''])))
            ->first();

        return new CsvReader($options);
    }

    private function unreadable(): SpreadsheetImportException
    {
        return new SpreadsheetImportException(['Não foi possível ler o arquivo. Confira se ele é mesmo uma planilha .xlsx ou .csv.']);
    }
}
