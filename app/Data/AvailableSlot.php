<?php

namespace App\Data;

use App\Enums\SeatingType;
use Carbon\CarbonImmutable;

final readonly class AvailableSlot
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public SeatingType $seatingType,
        public int $tablesRequired,
    ) {}
}
