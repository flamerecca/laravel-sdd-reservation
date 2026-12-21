<?php

namespace App\Actions\Reservations;

use App\Data\AvailableSlot;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FindNearbySlots
{
    public const WINDOW_MINUTES = 120;

    public const MAX_RESULTS = 5;

    public function __construct(private GetAvailableSlots $getAvailableSlots) {}

    /**
     * Suggest bookable times near a time that could not be booked, on the same day only.
     *
     * @return Collection<int, AvailableSlot>
     */
    public function handle(Team $team, CarbonImmutable $requestedStart, int $partySize): Collection
    {
        $localDate = $requestedStart->setTimezone($team->restaurantSetting->timezone)->toDateString();

        return $this->getAvailableSlots->handle($team, $localDate, $partySize)
            ->reject(fn (AvailableSlot $slot) => $slot->startsAt->equalTo($requestedStart))
            ->filter(fn (AvailableSlot $slot) => $this->distanceInMinutes($slot, $requestedStart) <= self::WINDOW_MINUTES)
            ->sortBy([
                fn (AvailableSlot $a, AvailableSlot $b) => $this->distanceInMinutes($a, $requestedStart) <=> $this->distanceInMinutes($b, $requestedStart),
                fn (AvailableSlot $a, AvailableSlot $b) => $a->startsAt <=> $b->startsAt,
            ])
            ->take(self::MAX_RESULTS)
            ->values();
    }

    private function distanceInMinutes(AvailableSlot $slot, CarbonImmutable $requestedStart): int
    {
        return (int) abs($slot->startsAt->diffInMinutes($requestedStart, false));
    }
}
