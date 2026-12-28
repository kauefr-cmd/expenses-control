<?php

namespace App\Spreadsheets;

use RuntimeException;

final class SpreadsheetImportException extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
