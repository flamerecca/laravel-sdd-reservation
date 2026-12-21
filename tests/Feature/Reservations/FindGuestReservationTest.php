<?php

use App\Actions\Reservations\FindGuestReservation;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\ModelNotFoundException;

beforeEach(function () {
    $this->restaurant = baselineRestaurant();
    $this->reservation = Reservation::factory()->onTables($this->restaurant['t1'])->create([
        'reference_code' => 'AB12CD34',
        'guest_phone' => '0912345678',
    ]);
});

test('LK-01 finds the reservation by code and the last four digits of the phone', function () {
    $found = app(FindGuestReservation::class)->handle($this->restaurant['team'], 'AB12CD34', '5678');

    expect($found->is($this->reservation))->toBeTrue()
        ->and($found->relationLoaded('diningTables'))->toBeTrue();
});

test('LK-02 a wrong phone ending is not found', function () {
    expect(fn () => app(FindGuestReservation::class)->handle($this->restaurant['team'], 'AB12CD34', '0000'))
        ->toThrow(ModelNotFoundException::class);
});

test('an unknown code is not found', function () {
    expect(fn () => app(FindGuestReservation::class)->handle($this->restaurant['team'], 'ZZZZZZZZ', '5678'))
        ->toThrow(ModelNotFoundException::class);
});

test('the digits must be the end of the phone, not just anywhere in it', function () {
    expect(fn () => app(FindGuestReservation::class)->handle($this->restaurant['team'], 'AB12CD34', '1234'))
        ->toThrow(ModelNotFoundException::class);
});

test('a reservation of another restaurant is never found', function () {
    $other = baselineRestaurant('harbor-bistro', '港邊小館');

    expect(fn () => app(FindGuestReservation::class)->handle($other['team'], 'AB12CD34', '5678'))
        ->toThrow(ModelNotFoundException::class);
});
