<?php

namespace App\Actions\Reservations;

use App\Data\HistoryActor;
use App\Enums\ReservationHistoryEvent;
use App\Models\Reservation;
use App\Models\ReservationHistory;

class RecordReservationHistory
{
    /**
     * Append a history entry. Call it inside the transaction that makes the change.
     *
     * The values hold only what changed. Never put the full phone or email in them.
     *
     * @param  array<string, mixed>|null  $from
     * @param  array<string, mixed>|null  $to
     */
    public function handle(
        Reservation $reservation,
        ReservationHistoryEvent $event,
        HistoryActor $actor,
        ?array $from = null,
        ?array $to = null,
    ): ReservationHistory {
        return ReservationHistory::create([
            'team_id' => $reservation->team_id,
            'reservation_id' => $reservation->id,
            'payload' => [
                'event' => $event->value,
                'actor' => ['type' => $actor->type->value, 'id' => $actor->id],
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
