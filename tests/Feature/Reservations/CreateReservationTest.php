<?php

use App\Actions\Reservations\CreateReservation;
use App\Data\NewReservation;
use App\Enums\ReservationStatus;
use App\Enums\SeatingType;
use App\Exceptions\SeatingConfirmationRequiredException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
});

/**
 * @param  array<int, SeatingType>  $accepted
 */
function newReservation(string $localStart, int $partySize = 2, string $phone = '0912345678', array $accepted = [SeatingType::Single]): NewReservation
{
    return new NewReservation(
        startsAt: CarbonImmutable::parse($localStart, 'Asia/Taipei'),
        partySize: $partySize,
        guestName: '王小明',
        guestPhone: $phone,
        guestEmail: null,
        notes: null,
        acceptedSeatingTypes: $accepted,
    );
}

function book(object $test, NewReservation $input): Reservation
{
    return app(CreateReservation::class)->handle($test->restaurant['team'], $input);
}

/**
 * @return array<int, string>
 */
function reservedLabels(Reservation $reservation): array
{
    return $reservation->diningTables->pluck('label')->sort()->values()->all();
}

test('RS-01 books the smallest fitting table and returns a confirmed reservation', function () {
    $reservation = book($this, newReservation('2026-12-18 19:00'));

    expect($reservation->status)->toBe(ReservationStatus::Confirmed)
        ->and($reservation->seating_type)->toBe(SeatingType::Single)
        ->and(reservedLabels($reservation))->toBe(['T1'])
        ->and($reservation->reference_code)->toMatch('/^[A-Z2-9]{8}$/')
        ->and($reservation->starts_at->setTimezone('Asia/Taipei')->format('H:i'))->toBe('19:00')
        ->and($reservation->ends_at->setTimezone('Asia/Taipei')->format('H:i'))->toBe('20:30')
        ->and($reservation->party_size)->toBe(2);
});

test('RS-02 falls back to a larger table when the smallest is taken', function () {
    book($this, newReservation('2026-12-18 19:00', phone: '0911111111'));

    $second = book($this, newReservation('2026-12-18 19:00', phone: '0922222222'));

    expect(reservedLabels($second))->toBe(['T2']);
});

test('RS-03 a slot with no seats left is refused and nothing is stored', function () {
    book($this, newReservation('2026-12-18 19:00', 4, '0911111111'));
    book($this, newReservation('2026-12-18 19:00', 6, '0922222222'));

    expect(fn () => book($this, newReservation('2026-12-18 19:00', 4, '0933333333')))
        ->toThrow(SlotUnavailableException::class)
        ->and(Reservation::count())->toBe(2);
});

test('RS-04 the last table goes to the first booker only', function () {
    book($this, newReservation('2026-12-18 19:00', 2, '0911111111'));
    book($this, newReservation('2026-12-18 19:00', 4, '0922222222'));

    book($this, newReservation('2026-12-18 19:00', 5, '0933333333'));

    expect(fn () => book($this, newReservation('2026-12-18 19:00', 5, '0944444444')))
        ->toThrow(SlotUnavailableException::class);
});

test('RS-05 a phone may hold at most two active reservations per day', function () {
    book($this, newReservation('2026-12-18 17:00'));
    book($this, newReservation('2026-12-18 19:00'));

    expect(fn () => book($this, newReservation('2026-12-18 19:30')))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('guest_phone'));
});

test('RS-06 a cancelled reservation does not count towards the daily limit', function () {
    Reservation::factory()->at('2026-12-18 17:00')->withStatus(ReservationStatus::Cancelled)
        ->create(['team_id' => $this->restaurant['team']->id]);
    book($this, newReservation('2026-12-18 17:00'));

    $reservation = book($this, newReservation('2026-12-18 19:00'));

    expect($reservation->exists)->toBeTrue();
});

test('BD-13 phone numbers written differently count as the same phone', function () {
    book($this, newReservation('2026-12-18 17:00', phone: '0912345678'));
    book($this, newReservation('2026-12-18 19:00', phone: '0912-345-678'));

    expect(fn () => book($this, newReservation('2026-12-18 19:30', phone: '0912 345 678')))
        ->toThrow(ValidationException::class);
});

test('the daily limit is counted per local day', function () {
    book($this, newReservation('2026-12-18 17:00'));
    book($this, newReservation('2026-12-18 19:00'));

    $nextDay = book($this, newReservation('2026-12-19 18:00'));

    expect($nextDay->exists)->toBeTrue();
});

test('RS-09 and BD-08 a start time after the last start is refused', function (string $start) {
    expect(fn () => book($this, newReservation($start)))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('starts_at'));
})->with(['too late' => '2026-12-18 20:00', 'after closing' => '2026-12-18 22:00', 'before opening' => '2026-12-18 16:30']);

test('MG-06 a closed date cannot be booked', function () {
    expect(fn () => book($this, newReservation('2026-12-25 19:00')))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('starts_at'));
});

test('a start time off the slot grid is refused', function () {
    expect(fn () => book($this, newReservation('2026-12-18 19:15')))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('starts_at'));
});

test('a start time inside the minimum lead time is refused', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 15:01', 'Asia/Taipei'));

    expect(fn () => book($this, newReservation('2026-12-17 17:00')))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('starts_at'));
});

test('BD-05 and BD-06 only the next sixty days can be booked', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));

    expect(fn () => book($this, newReservation('2027-02-16 18:00')))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('starts_at'));

    $lastDay = book($this, newReservation('2027-02-15 18:00'));

    expect($lastDay->exists)->toBeTrue();
});

test('BD-07 the last start time is accepted and ends at closing', function () {
    $reservation = book($this, newReservation('2026-12-18 19:30'));

    expect($reservation->ends_at->setTimezone('Asia/Taipei')->format('H:i'))->toBe('21:00');
});

test('RS-11 a combined plan needs the guest to accept it first', function () {
    try {
        book($this, newReservation('2026-12-18 19:00', 8));
        $this->fail('Expected a seating confirmation to be required.');
    } catch (SeatingConfirmationRequiredException $e) {
        expect($e->suggestedSeatingType)->toBe(SeatingType::Combined)
            ->and($e->tablesRequired)->toBe(2)
            ->and(Reservation::count())->toBe(0);
    }
});

test('RS-12 accepting combined seating books both tables', function () {
    $reservation = book($this, newReservation('2026-12-18 19:00', 8, accepted: [SeatingType::Combined]));

    expect($reservation->seating_type)->toBe(SeatingType::Combined)
        ->and(reservedLabels($reservation))->toBe(['T2', 'T3']);
});

test('RS-13 accepting split seating still gets the better combined plan', function () {
    $reservation = book($this, newReservation('2026-12-18 19:00', 8, accepted: [SeatingType::Split]));

    expect($reservation->seating_type)->toBe(SeatingType::Combined);
});

test('accepting only single seating never gets a better type refused', function () {
    $reservation = book($this, newReservation('2026-12-18 19:00', 2, accepted: [SeatingType::Combined]));

    expect($reservation->seating_type)->toBe(SeatingType::Single);
});

test('RS-14 accepting split seating books three tables for a party of eleven', function () {
    $reservation = book($this, newReservation('2026-12-18 19:00', 11, accepted: [SeatingType::Split]));

    expect($reservation->seating_type)->toBe(SeatingType::Split)
        ->and(reservedLabels($reservation))->toBe(['T1', 'T2', 'T3']);
});

test('a worse plan than the accepted types still needs confirmation', function () {
    try {
        book($this, newReservation('2026-12-18 19:00', 11, accepted: [SeatingType::Combined]));
        $this->fail('Expected a seating confirmation to be required.');
    } catch (SeatingConfirmationRequiredException $e) {
        expect($e->suggestedSeatingType)->toBe(SeatingType::Split)
            ->and($e->tablesRequired)->toBe(3);
    }
});

test('RS-16 a combined booking takes every table or none', function () {
    book($this, newReservation('2026-12-18 19:00', 2, '0911111111'));
    book($this, newReservation('2026-12-18 19:00', 4, '0922222222'));
    $combinedAttempt = fn () => book($this, newReservation('2026-12-18 19:00', 8, '0933333333', [SeatingType::Combined]));

    expect($combinedAttempt)->toThrow(SlotUnavailableException::class)
        ->and(Reservation::count())->toBe(2)
        ->and(DB::table('reservation_tables')->count())->toBe(2);
});

test('another restaurant never blocks this restaurant', function () {
    $other = baselineRestaurant('harbor-bistro', '港邊小館');
    Reservation::factory()->at('2026-12-18 19:00')->onTables($other['t1'], $other['t2'], $other['t3'])->create();

    $reservation = book($this, newReservation('2026-12-18 19:00'));

    expect($reservation->exists)->toBeTrue();
});
