<?php

namespace App\Exceptions;

use App\Enums\SeatingType;
use RuntimeException;

class SeatingConfirmationRequiredException extends RuntimeException
{
    public function __construct(
        public readonly SeatingType $suggestedSeatingType,
        public readonly int $tablesRequired,
    ) {
        parent::__construct('The guest must accept a different seating type first.');
    }
}
