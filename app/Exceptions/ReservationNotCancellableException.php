<?php

namespace App\Exceptions;

use App\Enums\ReservationStatus;
use RuntimeException;

class ReservationNotCancellableException extends RuntimeException
{
    public function __construct(public readonly ReservationStatus $status)
    {
        parent::__construct("A reservation in status {$status->value} cannot be cancelled.");
    }
}
