<?php

namespace App\Actions\Reservations;

use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ListBookableStarts
{
    /**
     * Start times on a day that respect opening hours, closed dates and the minimum lead time.
     *
     * Table availability is not considered here.
     *
     * @param  CarbonImmutable  $day  Local start of the day in the restaurant timezone.
     * @return Collection<int, CarbonImmutable>
     */
    public function handle(Team $team, CarbonImmutable $day): Collection
    {
        $setting = $team->restaurantSetting;

        if ($team->closedDates()->whereDate('date', $day->toDateString())->exists()) {
            return collect();
        }

        $earliestStart = CarbonImmutable::now()->addMinutes($setting->min_lead_minutes);
        $starts = collect();

        foreach ($team->servicePeriods()->where('weekday', $day->dayOfWeek)->get() as $period) {
            $opensAt = $day->setTimeFromTimeString($period->opens_at);
            $lastStart = $day->setTimeFromTimeString($period->closes_at)->subMinutes($setting->dining_minutes);

            for ($start = $opensAt; $start <= $lastStart; $start = $start->addMinutes($setting->slot_minutes)) {
                if ($start >= $earliestStart) {
                    $starts->push($start);
                }
            }
        }

        return $starts->values();
    }
}
