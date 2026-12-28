<?php

namespace App\Spreadsheets;

use Illuminate\Support\Str;

final readonly class SpreadsheetColumn
{
    /**
     * @param  list<string>  $aliases
     */
    public function __construct(
        public string $label,
        public bool $required = false,
        public array $aliases = [],
        public string $hint = '',
    ) {}

    public function matches(string $header): bool
    {
        $header = (string) preg_replace('/\s*\(.*\)$/', '', CellValue::normalized($header));

        foreach ([$this->label, ...$this->aliases] as $name) {
            if (Str::of($name)->ascii()->lower()->squish()->toString() === $header) {
                return true;
            }
        }

        return false;
    }
}
