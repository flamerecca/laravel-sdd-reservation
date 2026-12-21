<?php

use App\Actions\Reservations\GetAvailableSlots;
use App\Enums\ReservationStatus;
use App\Enums\SeatingType;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
});

/**
 * @return array<int, string>
 */
function slotTimes(iterable $slots): array
{
    return collect($slots)
        ->map(fn ($slot) => $slot->startsAt->setTimezone('Asia/Taipei')->format('H:i'))
        ->all();
}

test('AV-01 an empty weekday returns every slot until ninety minutes before closing', function () {
    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 2);

    expect(slotTimes($slots))->toBe(['17:00', '17:30', '18:00', '18:30', '19:00', '19:30'])
        ->and(collect($slots)->every(fn ($slot) => $slot->seatingType === SeatingType::Single))->toBeTrue();
});

test('AV-02 a closed date returns no slots', function () {
    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-25', 2);

    expect($slots)->toBeEmpty();
});

test('AV-03 slots earlier than the minimum lead time are hidden', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 16:00', 'Asia/Taipei'));

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-17', 2);

    expect(slotTimes($slots))->toBe(['18:00', '18:30', '19:00', '19:30']);
});

test('BD-01 a slot exactly at the minimum lead time is bookable', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 15:00', 'Asia/Taipei'));

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-17', 2);

    expect(slotTimes($slots))->toContain('17:00');
});

test('BD-02 a slot one minute short of the minimum lead time is hidden', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 15:01', 'Asia/Taipei'));

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-17', 2);

    expect(slotTimes($slots))->not->toContain('17:00')
        ->and(slotTimes($slots)[0])->toBe('17:30');
});

test('AV-04 slots overlapping a full house are hidden and the slot right after is kept', function () {
    foreach ([$this->restaurant['t1'], $this->restaurant['t2'], $this->restaurant['t3']] as $table) {
        Reservation::factory()->at('2026-12-18 18:00')->onTables($table)->create();
    }

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 2);

    expect(slotTimes($slots))->toBe(['19:30']);
});

test('a cancelled reservation does not block its table', function () {
    foreach ([$this->restaurant['t1'], $this->restaurant['t2'], $this->restaurant['t3']] as $table) {
        Reservation::factory()->at('2026-12-18 18:00')->withStatus(ReservationStatus::Cancelled)->onTables($table)->create();
    }

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 2);

    expect(slotTimes($slots))->toHaveCount(6);
});

test('AV-09 a party that fits a single table keeps the single seating type with one table', function () {
    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 5);

    expect(collect($slots)->every(fn ($slot) => $slot->seatingType === SeatingType::Single && $slot->tablesRequired === 1))->toBeTrue()
        ->and($slots)->toHaveCount(6);
});

test('AV-05 a party too large for any single table is offered combined seating on two tables', function () {
    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 8);

    expect(slotTimes($slots))->toHaveCount(6)
        ->and(collect($slots)->every(fn ($slot) => $slot->seatingType === SeatingType::Combined && $slot->tablesRequired === 2))->toBeTrue();
});

test('AV-07 a party too large for the combine group is offered split seating on three tables', function () {
    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 11);

    expect(slotTimes($slots))->toHaveCount(6)
        ->and(collect($slots)->every(fn ($slot) => $slot->seatingType === SeatingType::Split && $slot->tablesRequired === 3))->toBeTrue();
});

test('AV-08 slots without enough free seats are hidden while untouched slots stay', function () {
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t3'])->create();

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 8);

    expect(slotTimes($slots))->toBe(['17:00', '17:30']);
});

test('the seating type degrades from single to split as tables are taken', function () {
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t3'])->create();

    $slots = collect(app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 5))
        ->keyBy(fn ($slot) => $slot->startsAt->setTimezone('Asia/Taipei')->format('H:i'));

    expect($slots['17:00']->seatingType)->toBe(SeatingType::Single)
        ->and($slots['19:00']->seatingType)->toBe(SeatingType::Split)
        ->and($slots['19:00']->tablesRequired)->toBe(2);
});

test('inactive tables are never offered', function () {
    $this->restaurant['t3']->update(['is_active' => false]);

    $slots = app(GetAvailableSlots::class)->handle($this->restaurant['team'], '2026-12-18', 5);

    expect($slots)->toHaveCount(6)
        ->and(collect($slots)->every(fn ($slot) => $slot->seatingType === SeatingType::Split && $slot->tablesRequired === 2))->toBeTrue();
});
