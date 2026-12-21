<?php

namespace App\Actions\Reservations;

use App\Models\Reservation;
use App\Models\Team;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FindGuestReservation
{
    /**
     * Find a reservation from its code and the last four digits of the phone.
     *
     * A wrong code and a wrong phone ending fail the same way so the code cannot be probed.
     *
     * @throws ModelNotFoundException
     */
    public function handle(Team $team, string $referenceCode, string $phoneLastFour): Reservation
    {
        return Reservation::query()
            ->where('team_id', $team->id)
            ->where('reference_code', $referenceCode)
            ->where('guest_phone', 'like', '%'.$phoneLastFour)
            ->with('diningTables')
            ->firstOrFail();
    }
}
