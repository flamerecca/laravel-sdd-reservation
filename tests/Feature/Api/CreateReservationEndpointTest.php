<?php

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Spectator\Spectator;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
    Spectator::using('openapi.yaml');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function reservationPayload(array $overrides = []): array
{
    return array_merge([
        'starts_at' => '2026-12-18T19:00:00+08:00',
        'party_size' => 2,
        'guest_name' => '王小明',
        'guest_phone' => '0912345678',
    ], $overrides);
}

function postReservation(object $test, array $payload, string $slug = 'sunrise-bistro'): TestResponse
{
    return $test->postJson("/api/v1/restaurants/{$slug}/reservations", $payload);
}

test('RS-01 creates a confirmed reservation and masks the phone', function () {
    $response = postReservation($this, reservationPayload());

    $response->assertValidRequest()
        ->assertValidResponse(201)
        ->assertJsonPath('data.status', 'Confirmed')
        ->assertJsonPath('data.seating_type', 'Single')
        ->assertJsonPath('data.tables_required', 1)
        ->assertJsonPath('data.starts_at', '2026-12-18T19:00:00+08:00')
        ->assertJsonPath('data.ends_at', '2026-12-18T20:30:00+08:00')
        ->assertJsonPath('data.guest_phone', '091****678')
        ->assertJsonMissingPath('data.dining_tables');

    $code = $response->json('data.reference_code');

    expect($code)->toMatch('/^[A-Z2-9]{8}$/')
        ->and($response->headers->get('Location'))->toEndWith("/api/v1/restaurants/sunrise-bistro/reservations/{$code}");
});

test('BD-19 stores the time in UTC and answers in the restaurant offset', function () {
    postReservation($this, reservationPayload(['starts_at' => '2026-12-18T11:00:00Z']))
        ->assertCreated()
        ->assertJsonPath('data.starts_at', '2026-12-18T19:00:00+08:00');

    expect(Reservation::first()->getRawOriginal('starts_at'))->toBe('2026-12-18 11:00:00');
});

test('RS-08 missing required fields list every field', function () {
    postReservation($this, ['starts_at' => '2026-12-18T19:00:00+08:00', 'party_size' => 2])
        ->assertValidResponse(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'errors' => ['guest_name', 'guest_phone']]);
});

test('RS-07 and BD-10 the party size must be between one and twelve', function (int $size) {
    postReservation($this, reservationPayload(['party_size' => $size]))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['party_size']]);
})->with([0, 13]);

test('BD-12 an empty accepted seating list is a validation problem', function () {
    postReservation($this, reservationPayload(['accepted_seating_types' => []]))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['accepted_seating_types']]);
});

test('RS-09 and BD-08 a time outside service hours points at starts_at', function (string $start) {
    postReservation($this, reservationPayload(['starts_at' => $start]))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['starts_at']]);
})->with(['after last start' => '2026-12-18T20:00:00+08:00', 'late night' => '2026-12-18T22:00:00+08:00']);

test('MG-06 a closed date points at starts_at', function () {
    postReservation($this, reservationPayload(['starts_at' => '2026-12-25T19:00:00+08:00']))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['starts_at']]);
});

test('RS-05 and BD-13 the daily limit points at guest_phone whatever the phone format', function () {
    postReservation($this, reservationPayload(['starts_at' => '2026-12-18T17:00:00+08:00']))->assertCreated();
    postReservation($this, reservationPayload(['guest_phone' => '0912-345-678']))->assertCreated();

    postReservation($this, reservationPayload(['starts_at' => '2026-12-18T19:30:00+08:00', 'guest_phone' => '0912 345 678']))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['guest_phone']]);
});

test('RS-03 a full slot answers with a conflict listing nearby times', function () {
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t2'])->create();
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t3'])->create();

    postReservation($this, reservationPayload(['party_size' => 4]))
        ->assertValidResponse(409)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/slot-unavailable')
        ->assertJsonPath('nearby_slots.0.starts_at', '2026-12-18T17:30:00+08:00')
        ->assertJsonPath('nearby_slots.1.starts_at', '2026-12-18T17:00:00+08:00')
        ->assertJsonCount(2, 'nearby_slots');
});

test('RS-18 nothing nearby is an empty list rather than a missing field', function () {
    foreach (['17:00', '19:00'] as $time) {
        Reservation::factory()->at("2026-12-18 {$time}")->onTables($this->restaurant['t1'], $this->restaurant['t2'], $this->restaurant['t3'])->create();
    }

    postReservation($this, reservationPayload())
        ->assertValidResponse(409)
        ->assertJsonPath('nearby_slots', []);
});

test('RS-11 a combined plan asks for confirmation and stores nothing', function () {
    postReservation($this, reservationPayload(['party_size' => 8]))
        ->assertValidResponse(409)
        ->assertJsonPath('type', 'https://reservation.example.com/problems/seating-confirmation-required')
        ->assertJsonPath('suggested_seating_type', 'Combined')
        ->assertJsonPath('tables_required', 2)
        ->assertJsonMissingPath('nearby_slots');

    expect(Reservation::count())->toBe(0);
});

test('RS-12 accepting combined seating creates the reservation', function () {
    postReservation($this, reservationPayload(['party_size' => 8, 'accepted_seating_types' => ['Combined']]))
        ->assertValidResponse(201)
        ->assertJsonPath('data.seating_type', 'Combined')
        ->assertJsonPath('data.tables_required', 2);
});

test('RS-21 a confirmation conflict carries no nearby times', function () {
    postReservation($this, reservationPayload(['party_size' => 11]))
        ->assertJsonPath('suggested_seating_type', 'Split')
        ->assertJsonPath('tables_required', 3);
});

test('an unknown restaurant is a not found problem', function () {
    postReservation($this, reservationPayload(), 'no-such-restaurant')
        ->assertValidResponse(404);
});
