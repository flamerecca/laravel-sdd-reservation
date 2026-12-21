<?php

namespace App\Actions\Reservations;

use App\Data\HistoryActor;
use App\Enums\ActorType;
use App\Enums\ReservationHistoryEvent;
use App\Enums\ReservationStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\ReservationNotCancellableException;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CancelReservation
{
    public function __construct(private RecordReservationHistory $recordHistory) {}

    /**
     * Cancel a reservation on behalf of the guest, who may only do so before the cutoff.
     *
     * @throws ReservationNotCancellableException When the reservation is no longer confirmed.
     * @throws CancellationCutoffPassedException When the dining time is too close.
     */
    public function handle(Reservation $reservation, HistoryActor $actor = new HistoryActor(ActorType::Guest)): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor) {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($reservation->status !== ReservationStatus::Confirmed) {
                throw new ReservationNotCancellableException($reservation->status);
            }

            $cutoffMinutes = $reservation->team->restaurantSetting->cancel_cutoff_minutes;

            if (CarbonImmutable::now()->greaterThan($reservation->starts_at->subMinutes($cutoffMinutes))) {
                throw new CancellationCutoffPassedException($cutoffMinutes);
            }

            $reservation->update([
                'status' => ReservationStatus::Cancelled,
                'cancelled_at' => CarbonImmutable::now(),
            ]);

            $this->recordHistory->handle(
                $reservation,
                ReservationHistoryEvent::StatusChanged,
                $actor,
                from: ['status' => ReservationStatus::Confirmed->value],
                to: ['status' => ReservationStatus::Cancelled->value],
            );

            return $reservation->load('diningTables');
        });
    }
}
