<?php

namespace Tests\Concerns;

use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

trait ReadsSpreadsheets
{
    /**
     * @return list<list<mixed>>
     */
    protected function readSpreadsheet(string $content, string $extension): array
    {
        $path = tempnam(sys_get_temp_dir(), 'teste').'.'.$extension;
        file_put_contents($path, $content);

        if ($extension === 'csv') {
            $options = new CsvOptions;
            $options->FIELD_DELIMITER = ';';
            $reader = new CsvReader($options);
        } else {
            $reader = new XlsxReader;
        }

        $rows = [];

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }

                break;
            }

            $reader->close();
        } finally {
            @unlink($path);
        }

        return $rows;
    }

    /**
     * @return array<string, list<list<mixed>>>
     */
    protected function readWorkbook(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'teste').'.xlsx';
        file_put_contents($path, $content);

        $reader = new XlsxReader;
        $sheets = [];

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                $sheets[$sheet->getName()] = [];

                foreach ($sheet->getRowIterator() as $row) {
                    $sheets[$sheet->getName()][] = $row->toArray();
                }
            }

            $reader->close();
        } finally {
            @unlink($path);
        }

        return $sheets;
    }
}
