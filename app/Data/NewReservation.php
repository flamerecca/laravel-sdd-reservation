<?php

namespace App\Data;

use App\Enums\SeatingType;
use Carbon\CarbonImmutable;

final readonly class NewReservation
{
    /**
     * @param  array<int, SeatingType>  $acceptedSeatingTypes
     */
    public function __construct(
        public CarbonImmutable $startsAt,
        public int $partySize,
        public string $guestName,
        public string $guestPhone,
        public ?string $guestEmail = null,
        public ?string $notes = null,
        public array $acceptedSeatingTypes = [SeatingType::Single],
    ) {}
}
