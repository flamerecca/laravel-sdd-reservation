<?php

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Spectator\Spectator;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
    Spectator::using('openapi.yaml');
});

function availabilityUrl(string $query, string $slug = 'sunrise-bistro'): string
{
    return "/api/v1/restaurants/{$slug}/availability?{$query}";
}

test('AV-01 lists the bookable slots with their seating type in the restaurant time zone', function () {
    $response = $this->getJson(availabilityUrl('date=2026-12-18&party_size=2'));

    $response->assertValidRequest()
        ->assertValidResponse(200)
        ->assertJsonPath('data.date', '2026-12-18')
        ->assertJsonPath('data.party_size', 2)
        ->assertJsonPath('data.timezone', 'Asia/Taipei')
        ->assertJsonCount(6, 'data.slots')
        ->assertJsonPath('data.slots.0.starts_at', '2026-12-18T17:00:00+08:00')
        ->assertJsonPath('data.slots.0.ends_at', '2026-12-18T18:30:00+08:00')
        ->assertJsonPath('data.slots.0.seating_type', 'Single')
        ->assertJsonPath('data.slots.0.tables_required', 1);
});

test('AV-02 a closed date answers with an empty list', function () {
    $this->getJson(availabilityUrl('date=2026-12-25&party_size=2'))
        ->assertValidResponse(200)
        ->assertJsonPath('data.slots', []);
});

test('AV-05 a large party is offered combined seating', function () {
    $this->getJson(availabilityUrl('date=2026-12-18&party_size=8'))
        ->assertValidResponse(200)
        ->assertJsonPath('data.slots.0.seating_type', 'Combined')
        ->assertJsonPath('data.slots.0.tables_required', 2);
});

test('AV-04 slots taken by reservations are not listed', function () {
    Reservation::factory()->at('2026-12-18 18:00')->onTables($this->restaurant['t1'], $this->restaurant['t2'], $this->restaurant['t3'])->create();

    $this->getJson(availabilityUrl('date=2026-12-18&party_size=2'))
        ->assertValidResponse(200)
        ->assertJsonCount(1, 'data.slots')
        ->assertJsonPath('data.slots.0.starts_at', '2026-12-18T19:30:00+08:00');
});

test('BD-05 the last bookable day is accepted', function () {
    $this->getJson(availabilityUrl('date=2027-02-15&party_size=2'))->assertValidResponse(200);
});

test('AV-06 and BD-06 a date beyond the booking window is a validation problem', function () {
    $this->getJson(availabilityUrl('date=2027-02-16&party_size=2'))
        ->assertValidResponse(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/validation-failed')
        ->assertJsonStructure(['errors' => ['date']]);
});

test('a date in the past is a validation problem', function () {
    $this->getJson(availabilityUrl('date=2026-12-16&party_size=2'))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['date']]);
});

test('a missing party size or one above twelve is a validation problem', function (string $query) {
    $this->getJson(availabilityUrl($query))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => ['party_size']]);
})->with(['missing' => 'date=2026-12-18', 'too large' => 'date=2026-12-18&party_size=13', 'zero' => 'date=2026-12-18&party_size=0']);

test('BD-11 an unknown restaurant is a not found problem', function () {
    $this->getJson(availabilityUrl('date=2026-12-18&party_size=2', 'no-such-restaurant'))
        ->assertValidResponse(404)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/not-found');
});

test('another restaurant reservations do not leak into the result', function () {
    $other = baselineRestaurant('harbor-bistro', '港邊小館');
    Reservation::factory()->at('2026-12-18 18:00')->onTables($other['t1'], $other['t2'], $other['t3'])->create();

    $this->getJson(availabilityUrl('date=2026-12-18&party_size=2'))
        ->assertJsonCount(6, 'data.slots');
});
