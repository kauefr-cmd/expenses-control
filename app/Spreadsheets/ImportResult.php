<?php

namespace App\Spreadsheets;

final readonly class ImportResult
{
    public function __construct(
        public int $records,
        public int $categories,
    ) {}
}
