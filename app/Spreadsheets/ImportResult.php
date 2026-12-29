<?php

namespace App\Spreadsheets;

final readonly class ImportResult
{
    /**
     * @param  list<string>  $skipped
     */
    public function __construct(
        public int $records,
        public int $categories,
        public array $skipped = [],
    ) {}
}
