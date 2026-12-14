<?php

namespace App\Models\Contracts;

interface CanBeInUse
{
    /**
     * Indica se outros registros dependem deste, o que impede excluí-lo.
     */
    public function isInUse(): bool;
}
