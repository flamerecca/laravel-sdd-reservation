<?php

namespace App\Exceptions;

use RuntimeException;

class CancellationCutoffPassedException extends RuntimeException
{
    public function __construct(public readonly int $cutoffMinutes)
    {
        parent::__construct("A guest can only cancel at least {$cutoffMinutes} minutes before the reservation.");
    }
}
