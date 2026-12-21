<?php

namespace App\Actions\Reservations;

use App\Data\AvailableSlot;
use App\Models\Reservation;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetAvailableSlots
{
    public function __construct(
        private FindSeatingPlan $findSeatingPlan,
        private ListBookableStarts $listBookableStarts,
    ) {}

    /**
     * List the bookable start times for a date and party size.
     *
     * @return Collection<int, AvailableSlot>
     */
    public function handle(Team $team, string $date, int $partySize): Collection
    {
        $setting = $team->restaurantSetting;
        $day = CarbonImmutable::parse($date, $setting->timezone)->startOfDay();

        $starts = $this->listBookableStarts->handle($team, $day);

        if ($starts->isEmpty()) {
            return collect();
        }

        $tables = $team->diningTables()->where('is_active', true)->get();
        $busyTableWindows = $this->busyTableWindows($team, $starts->first(), $starts->last()->addMinutes($setting->dining_minutes));

        $slots = collect();

        foreach ($starts as $start) {
            $end = $start->addMinutes($setting->dining_minutes);

            $freeTables = $tables->reject(
                fn ($table) => $this->isBusy($busyTableWindows[$table->id] ?? [], $start, $end),
            );
            $plan = $this->findSeatingPlan->handle($freeTables, $partySize);

            if ($plan !== null) {
                $slots->push(new AvailableSlot($start, $end, $plan->seatingType, $plan->tablesRequired()));
            }
        }

        return $slots;
    }

    /**
     * Occupied windows keyed by table id.
     *
     * @return array<int, array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>>
     */
    private function busyTableWindows(Team $team, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $windows = [];

        $reservations = Reservation::query()
            ->where('team_id', $team->id)
            ->occupyingTables()
            ->overlapping($from, $to)
            ->with('diningTables:id')
            ->get();

        foreach ($reservations as $reservation) {
            foreach ($reservation->diningTables as $table) {
                $windows[$table->id][] = [
                    CarbonImmutable::instance($reservation->starts_at),
                    CarbonImmutable::instance($reservation->ends_at),
                ];
            }
        }

        return $windows;
    }

    /**
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $windows
     */
    private function isBusy(array $windows, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($windows as [$busyStart, $busyEnd]) {
            if ($busyStart < $end && $busyEnd > $start) {
                return true;
            }
        }

        return false;
    }
}
