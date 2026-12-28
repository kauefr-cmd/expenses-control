<?php

namespace App\Spreadsheets;

final readonly class SpreadsheetSheet
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<mixed>>  $rows
     * @param  list<float>  $columnWidths
     */
    public function __construct(
        public array $headers,
        public iterable $rows,
        public ?string $name = null,
        public array $columnWidths = [],
    ) {}
}
