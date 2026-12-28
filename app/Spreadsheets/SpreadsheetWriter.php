<?php

namespace App\Spreadsheets;

use DateTimeInterface;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\CSV\Options as CsvOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

final class SpreadsheetWriter
{
    public const CSV_DELIMITER = ';';

    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r", "\n", '＝', '＋', '－', '＠'];

    public function write(SpreadsheetFormat $format, array $headers, iterable $rows): string
    {
        return $this->output($format, [new SpreadsheetSheet($headers, $rows)]);
    }

    /**
     * @param  list<SpreadsheetSheet>  $sheets
     */
    public function workbook(array $sheets): string
    {
        return $this->output(SpreadsheetFormat::Xlsx, $sheets);
    }

    /**
     * @param  list<SpreadsheetSheet>  $sheets
     */
    private function output(SpreadsheetFormat $format, array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'planilha');

        $writer = $format === SpreadsheetFormat::Csv
            ? new CsvWriter($this->csvOptions())
            : new XlsxWriter;

        try {
            $writer->openToFile($path);

            foreach ($sheets as $index => $sheet) {
                if ($writer instanceof XlsxWriter) {
                    $this->setUpSheet($index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent(), $sheet);
                }

                $writer->addRow(Row::fromValues($sheet->headers, (new Style)->setFontBold()));

                foreach ($sheet->rows as $row) {
                    $writer->addRow(new Row(array_map(fn (mixed $value): Cell => $this->cell($format, $value), $row)));
                }
            }

            $writer->close();

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    private function setUpSheet(Sheet $sheet, SpreadsheetSheet $content): void
    {
        if ($content->name !== null) {
            $sheet->setName($content->name);
        }

        foreach ($content->columnWidths as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }
    }

    private function cell(SpreadsheetFormat $format, mixed $value): Cell
    {
        if (is_string($value) && $value !== '') {
            return new StringCell($format === SpreadsheetFormat::Csv ? $this->asPlainText($value) : $value, null);
        }

        if ($format === SpreadsheetFormat::Csv) {
            return Cell::fromValue(match (true) {
                is_float($value) => number_format($value, 2, ',', ''),
                $value instanceof DateTimeInterface => $value->format('d/m/Y'),
                default => $value === null ? '' : (string) $value,
            });
        }

        return match (true) {
            is_float($value) => Cell::fromValue($value, (new Style)->setFormat('#,##0.00')),
            $value instanceof DateTimeInterface => Cell::fromValue($value, (new Style)->setFormat('dd/mm/yyyy')),
            default => Cell::fromValue($value),
        };
    }

    private function asPlainText(string $value): string
    {
        return Str::startsWith($value, self::FORMULA_PREFIXES) ? "'".$value : $value;
    }

    private function csvOptions(): CsvOptions
    {
        $options = new CsvOptions;
        $options->FIELD_DELIMITER = self::CSV_DELIMITER;

        return $options;
    }
}
