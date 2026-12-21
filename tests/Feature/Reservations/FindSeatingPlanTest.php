<?php

use App\Actions\Reservations\FindSeatingPlan;
use App\Enums\SeatingType;
use App\Models\DiningTable;
use Illuminate\Support\Collection;

/**
 * Build in-memory tables from [label, capacity, combineGroup] rows, ids follow row order.
 *
 * @param  array<int, array{0: string, 1: int, 2?: string|null}>  $rows
 * @return Collection<int, DiningTable>
 */
function freeTables(array $rows): Collection
{
    return collect($rows)->values()->map(fn (array $row, int $index) => DiningTable::factory()->make([
        'id' => $index + 1,
        'label' => $row[0],
        'capacity' => $row[1],
        'combine_group' => $row[2] ?? null,
    ]));
}

/**
 * @return array<int, string>
 */
function planLabels(?object $plan): array
{
    return $plan?->tables->pluck('label')->all() ?? [];
}

test('a party takes the smallest single table that fits', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['T1', 2], ['T2', 4, 'window'], ['T3', 6, 'window']]), 3);

    expect($plan->seatingType)->toBe(SeatingType::Single)
        ->and(planLabels($plan))->toBe(['T2']);
});

test('equal sized single tables are broken by the lowest id', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['A', 4], ['B', 4]]), 4);

    expect(planLabels($plan))->toBe(['A']);
});

test('AV-05 combines tables of the same group when no single table fits', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['T1', 2], ['T2', 4, 'window'], ['T3', 6, 'window']]), 8);

    expect($plan->seatingType)->toBe(SeatingType::Combined)
        ->and(planLabels($plan))->toBe(['T2', 'T3']);
});

test('combining prefers the fewest tables and then the smallest total capacity', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['A', 4, 'g'], ['B', 4, 'g'], ['C', 2, 'g']]), 6);

    expect($plan->seatingType)->toBe(SeatingType::Combined)
        ->and(planLabels($plan))->toBe(['A', 'C']);
});

test('tables from different groups are never combined', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['A', 4, 'g1'], ['B', 4, 'g2']]), 8);

    expect($plan->seatingType)->toBe(SeatingType::Split)
        ->and(planLabels($plan))->toBe(['A', 'B']);
});

test('AV-07 splits across tables when the combine group is too small', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['T1', 2], ['T2', 4, 'window'], ['T3', 6, 'window']]), 11);

    expect($plan->seatingType)->toBe(SeatingType::Split)
        ->and(planLabels($plan))->toBe(['T1', 'T2', 'T3']);
});

test('RS-15 a plan never uses more than three tables', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['A', 2], ['B', 2], ['C', 2], ['D', 2]]), 8);

    expect($plan)->toBeNull();
});

test('AV-08 returns nothing when the free seats are not enough', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['T1', 2], ['T2', 4, 'window']]), 8);

    expect($plan)->toBeNull();
});

test('a party that exactly fills three tables is accepted', function () {
    $plan = app(FindSeatingPlan::class)->handle(freeTables([['A', 4], ['B', 4], ['C', 4]]), 12);

    expect($plan->seatingType)->toBe(SeatingType::Split)
        ->and($plan->tables)->toHaveCount(3);
});
