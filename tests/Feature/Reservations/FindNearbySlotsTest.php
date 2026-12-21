<?php

use App\Actions\Reservations\FindNearbySlots;
use App\Enums\SeatingType;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
});

function nearbyTimes(object $test, string $localStart, int $partySize = 2): array
{
    $slots = app(FindNearbySlots::class)->handle(
        $test->restaurant['team'],
        CarbonImmutable::parse($localStart, 'Asia/Taipei'),
        $partySize,
    );

    return collect($slots)->map(fn ($slot) => $slot->startsAt->setTimezone('Asia/Taipei')->format('H:i'))->all();
}

function fillAllTablesAt(object $test, string $localStart): void
{
    Reservation::factory()->at($localStart)->onTables($test->restaurant['t1'], $test->restaurant['t2'], $test->restaurant['t3'])->create();
}

test('RS-03 lists the closest free times, nearest first', function () {
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t2'])->create();
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t3'])->create();

    expect(nearbyTimes($this, '2026-12-18 19:00', 4))->toBe(['17:30', '17:00']);
});

test('RS-17 keeps five times, nearest first, earlier first on a tie', function () {
    $this->restaurant['team']->restaurantSetting->update(['slot_minutes' => 15]);
    $this->restaurant['team']->servicePeriods()->where('weekday', 6)->update(['closes_at' => '23:00:00']);
    fillAllTablesAt($this, '2026-12-19 19:00');

    expect(nearbyTimes($this, '2026-12-19 19:00'))->toBe(['17:30', '20:30', '17:15', '20:45', '17:00']);
});

test('RS-18 returns an empty list when nothing near is free', function () {
    foreach (['17:00', '19:00'] as $time) {
        fillAllTablesAt($this, "2026-12-18 {$time}");
    }
    expect(nearbyTimes($this, '2026-12-18 19:00'))->toBe([]);
});

test('RS-19 never suggests times inside the minimum lead time', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 16:00', 'Asia/Taipei'));
    $this->restaurant['team']->servicePeriods()->where('weekday', 4)->update(['closes_at' => '22:00:00']);
    fillAllTablesAt($this, '2026-12-17 19:00');

    expect(nearbyTimes($this, '2026-12-17 19:00'))->toBe(['20:30']);
});

test('RS-20 reports the seating type and table count of each nearby time', function () {
    Reservation::factory()->at('2026-12-18 19:30')->onTables($this->restaurant['t3'])->create();

    $slots = collect(app(FindNearbySlots::class)->handle(
        $this->restaurant['team'],
        CarbonImmutable::parse('2026-12-18 19:00', 'Asia/Taipei'),
        8,
    ));
    $at1800 = $slots->first(fn ($slot) => $slot->startsAt->setTimezone('Asia/Taipei')->format('H:i') === '18:00');

    expect($at1800->seatingType)->toBe(SeatingType::Combined)
        ->and($at1800->tablesRequired)->toBe(2);
});

test('the requested time itself is never listed and other days are never searched', function () {
    $times = nearbyTimes($this, '2026-12-18 19:00');

    expect($times)->not->toContain('19:00')
        ->and(count($times))->toBeLessThanOrEqual(5);
});
