<?php

namespace App\Actions\Reservations;

use App\Data\HistoryActor;
use App\Data\NewReservation;
use App\Enums\ActorType;
use App\Enums\ReservationHistoryEvent;
use App\Enums\ReservationStatus;
use App\Exceptions\SeatingConfirmationRequiredException;
use App\Exceptions\SlotUnavailableException;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateReservation
{
    private const MAX_ACTIVE_RESERVATIONS_PER_PHONE_PER_DAY = 2;

    private const REFERENCE_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private FindSeatingPlan $findSeatingPlan,
        private ListBookableStarts $listBookableStarts,
        private RecordReservationHistory $recordHistory,
    ) {}

    /**
     * Book a table for a guest.
     *
     * @throws ValidationException When the start time or phone breaks a booking rule.
     * @throws SlotUnavailableException When no seating plan fits the requested time.
     * @throws SeatingConfirmationRequiredException When only a seating type the guest has not accepted fits.
     */
    public function handle(Team $team, NewReservation $input, HistoryActor $actor = new HistoryActor(ActorType::Guest)): Reservation
    {
        $setting = $team->restaurantSetting;
        $startsAt = $input->startsAt->setTimezone($setting->timezone);
        $endsAt = $startsAt->addMinutes($setting->dining_minutes);
        $phone = Reservation::normalizePhone($input->guestPhone);

        $this->assertStartIsBookable($team, $startsAt);

        return DB::transaction(function () use ($team, $input, $actor, $startsAt, $endsAt, $phone) {
            $this->assertPhoneIsUnderDailyLimit($team, $phone, $startsAt);

            $plan = $this->findSeatingPlan->handle($this->lockFreeTables($team, $startsAt, $endsAt), $input->partySize);

            if ($plan === null) {
                throw new SlotUnavailableException;
            }

            if (! $plan->seatingType->isCoveredBy($input->acceptedSeatingTypes)) {
                throw new SeatingConfirmationRequiredException($plan->seatingType, $plan->tablesRequired());
            }

            $reservation = Reservation::create([
                'team_id' => $team->id,
                'reference_code' => $this->generateReferenceCode(),
                'starts_at' => $startsAt->utc(),
                'ends_at' => $endsAt->utc(),
                'party_size' => $input->partySize,
                'seating_type' => $plan->seatingType,
                'guest_name' => $input->guestName,
                'guest_phone' => $phone,
                'guest_email' => $input->guestEmail,
                'notes' => $input->notes,
                'status' => ReservationStatus::Confirmed,
            ]);

            foreach ($plan->tables as $table) {
                $reservation->diningTables()->attach($table->id, ['team_id' => $team->id]);
            }

            $reservation->load('diningTables');

            $this->recordHistory->handle($reservation, ReservationHistoryEvent::Created, $actor, to: [
                'status' => $reservation->status->value,
                'seating_type' => $reservation->seating_type->value,
                'tables' => $reservation->diningTables->pluck('label')->sort()->values()->all(),
                'party_size' => $reservation->party_size,
            ]);

            return $reservation;
        });
    }

    private function assertStartIsBookable(Team $team, CarbonImmutable $startsAt): void
    {
        $setting = $team->restaurantSetting;
        $day = $startsAt->startOfDay();
        $lastBookableDay = CarbonImmutable::now($setting->timezone)->startOfDay()->addDays($setting->booking_window_days);

        $isBookable = $day <= $lastBookableDay
            && $this->listBookableStarts->handle($team, $day)->contains(fn (CarbonImmutable $start) => $start->equalTo($startsAt));

        if (! $isBookable) {
            throw ValidationException::withMessages([
                'starts_at' => 'The start time is not within a bookable service period.',
            ]);
        }
    }

    private function assertPhoneIsUnderDailyLimit(Team $team, string $phone, CarbonImmutable $startsAt): void
    {
        $activeStatuses = [ReservationStatus::Confirmed, ReservationStatus::Seated];

        $count = Reservation::query()
            ->where('team_id', $team->id)
            ->where('guest_phone', $phone)
            ->whereIn('status', $activeStatuses)
            ->where('starts_at', '>=', $startsAt->startOfDay()->utc())
            ->where('starts_at', '<', $startsAt->endOfDay()->utc())
            ->count();

        if ($count >= self::MAX_ACTIVE_RESERVATIONS_PER_PHONE_PER_DAY) {
            throw ValidationException::withMessages([
                'guest_phone' => 'This phone already has the maximum number of reservations for the day.',
            ]);
        }
    }

    /**
     * Lock every active table in id order, then drop the ones already taken in the window.
     *
     * Locking in a fixed order keeps two combined bookings from waiting on each other.
     *
     * @return Collection<int, DiningTable>
     */
    private function lockFreeTables(Team $team, CarbonImmutable $startsAt, CarbonImmutable $endsAt)
    {
        $tables = $team->diningTables()->where('is_active', true)->orderBy('id')->lockForUpdate()->get();

        $takenTableIds = Reservation::query()
            ->where('team_id', $team->id)
            ->occupyingTables()
            ->overlapping($startsAt, $endsAt)
            ->with('diningTables:id')
            ->get()
            ->flatMap(fn (Reservation $reservation) => $reservation->diningTables->pluck('id'))
            ->all();

        return $tables->reject(fn ($table) => in_array($table->id, $takenTableIds, true))->values();
    }

    private function generateReferenceCode(): string
    {
        do {
            $code = collect(range(1, 8))
                ->map(fn () => self::REFERENCE_CODE_ALPHABET[random_int(0, strlen(self::REFERENCE_CODE_ALPHABET) - 1)])
                ->implode('');
        } while (Reservation::where('reference_code', $code)->exists());

        return Str::upper($code);
    }
}
