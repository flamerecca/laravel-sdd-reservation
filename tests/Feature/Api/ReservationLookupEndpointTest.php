<?php

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Spectator\Spectator;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
    $this->reservation = Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t1'])->create([
        'reference_code' => 'AB12CD34',
        'guest_phone' => '0912345678',
    ]);
    Spectator::using('openapi.yaml');
});

function reservationUrl(string $code, string $query = 'phone_last4=5678', string $slug = 'sunrise-bistro'): string
{
    return "/api/v1/restaurants/{$slug}/reservations/{$code}?{$query}";
}

test('LK-01 returns the reservation with a masked phone and no table numbers', function () {
    $this->getJson(reservationUrl('AB12CD34'))
        ->assertValidRequest()
        ->assertValidResponse(200)
        ->assertJsonPath('data.reference_code', 'AB12CD34')
        ->assertJsonPath('data.status', 'Confirmed')
        ->assertJsonPath('data.starts_at', '2026-12-18T19:00:00+08:00')
        ->assertJsonPath('data.guest_phone', '091****678')
        ->assertJsonPath('data.tables_required', 1)
        ->assertJsonMissingPath('data.dining_tables');
});

test('LK-02 and BD-17 a wrong phone ending and an unknown code answer alike', function () {
    $wrongPhone = $this->getJson(reservationUrl('AB12CD34', 'phone_last4=0000'))->assertValidResponse(404);
    $unknownCode = $this->getJson(reservationUrl('ZZZZZZZZ'))->assertValidResponse(404);

    expect($wrongPhone->json())->toMatchArray(collect($unknownCode->json())->except('instance')->all())
        ->and($wrongPhone->headers->get('Content-Type'))->toBe('application/problem+json')
        ->and($wrongPhone->json('type'))->toBe('https://reservation.example.com/problems/not-found');
});

test('a malformed phone ending is a validation problem', function (string $query) {
    $this->getJson(reservationUrl('AB12CD34', $query))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['phone_last4']]);
})->with(['missing' => '', 'too short' => 'phone_last4=567', 'letters' => 'phone_last4=56ab']);

test('an unknown restaurant is a not found problem', function () {
    $this->getJson(reservationUrl('AB12CD34', slug: 'no-such-restaurant'))->assertValidResponse(404);
});

test('a reservation of another restaurant is never returned', function () {
    baselineRestaurant('harbor-bistro', '港邊小館');

    $this->getJson(reservationUrl('AB12CD34', slug: 'harbor-bistro'))->assertValidResponse(404);
});

test('CN-01 cancels and returns the cancelled reservation', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));

    $this->deleteJson(reservationUrl('AB12CD34'))
        ->assertValidRequest()
        ->assertValidResponse(200)
        ->assertJsonPath('data.status', 'Cancelled')
        ->assertJsonPath('data.cancelled_at', '2026-12-18T14:00:00+08:00');

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Cancelled);
});

test('CN-02 and BD-04 a cancellation inside the cutoff is forbidden', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 16:00', 'Asia/Taipei'));

    $this->deleteJson(reservationUrl('AB12CD34'))
        ->assertValidResponse(403)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/cancellation-cutoff-passed');

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Confirmed);
});

test('CN-03 cancelling an already cancelled reservation is a conflict', function () {
    $this->reservation->update(['status' => ReservationStatus::Cancelled]);

    $this->deleteJson(reservationUrl('AB12CD34'))
        ->assertValidResponse(409)
        ->assertJsonPath('type', 'https://reservation.example.com/problems/reservation-not-cancellable');
});

test('cancelling with a wrong phone ending changes nothing', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));

    $this->deleteJson(reservationUrl('AB12CD34', 'phone_last4=0000'))->assertValidResponse(404);

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Confirmed);
});
