<?php

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\GetAvailableSlots;
use App\Enums\ReservationStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\ReservationNotCancellableException;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->restaurant = baselineRestaurant();
    $this->reservation = Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t1'])->create();
});

function cancelAt(object $test, string $now): Reservation
{
    Carbon::setTestNow(Carbon::parse($now, 'Asia/Taipei'));

    return app(CancelReservation::class)->handle($test->reservation);
}

test('CN-01 cancels before the cutoff and frees the table', function () {
    $cancelled = cancelAt($this, '2026-12-18 14:00');

    expect($cancelled->status)->toBe(ReservationStatus::Cancelled)
        ->and($cancelled->cancelled_at->setTimezone('Asia/Taipei')->format('Y-m-d H:i'))->toBe('2026-12-18 14:00');

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 2);

    expect($slots->map(fn ($slot) => $slot->startsAt->setTimezone('Asia/Taipei')->format('H:i')))->toContain('19:00');
});

test('CN-02 refuses to cancel after the cutoff and keeps the reservation', function () {
    expect(fn () => cancelAt($this, '2026-12-18 16:00'))->toThrow(CancellationCutoffPassedException::class)
        ->and($this->reservation->fresh()->status)->toBe(ReservationStatus::Confirmed)
        ->and($this->reservation->fresh()->cancelled_at)->toBeNull();
});

test('BD-03 exactly four hours before is still allowed', function () {
    expect(cancelAt($this, '2026-12-18 15:00')->status)->toBe(ReservationStatus::Cancelled);
});

test('BD-04 one minute inside the cutoff is refused', function () {
    expect(fn () => cancelAt($this, '2026-12-18 15:01'))->toThrow(CancellationCutoffPassedException::class);
});

test('CN-03 cancelling twice is a conflict', function () {
    cancelAt($this, '2026-12-18 14:00');

    expect(fn () => cancelAt($this, '2026-12-18 14:30'))->toThrow(ReservationNotCancellableException::class);
});

test('only a confirmed reservation can be cancelled', function (ReservationStatus $status) {
    $this->reservation->update(['status' => $status]);

    expect(fn () => cancelAt($this, '2026-12-18 10:00'))->toThrow(ReservationNotCancellableException::class);
})->with([ReservationStatus::Seated, ReservationStatus::Completed, ReservationStatus::NoShow]);

test('a reservation that is not confirmed reports the status problem even past the cutoff', function () {
    $this->reservation->update(['status' => ReservationStatus::Cancelled]);

    expect(fn () => cancelAt($this, '2026-12-18 18:00'))->toThrow(ReservationNotCancellableException::class);
});
