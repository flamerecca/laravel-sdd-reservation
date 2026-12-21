<?php

use App\Models\ClosedDate;
use App\Models\DiningTable;
use App\Models\RestaurantSetting;
use App\Models\ServicePeriod;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Build the baseline restaurant described in docs/test-data.md.
 *
 * @return array{team: Team, t1: DiningTable, t2: DiningTable, t3: DiningTable}
 */
function baselineRestaurant(string $slug = 'sunrise-bistro', string $name = '日出小館'): array
{
    $team = Team::factory()->create(['name' => $name]);

    RestaurantSetting::factory()->for($team)->create(['slug' => $slug]);

    $tables = [
        't1' => DiningTable::factory()->for($team)->seats(2)->create(['label' => 'T1']),
        't2' => DiningTable::factory()->for($team)->seats(4)->inGroup('window')->create(['label' => 'T2']),
        't3' => DiningTable::factory()->for($team)->seats(6)->inGroup('window')->create(['label' => 'T3']),
    ];

    foreach ([1, 2, 3, 4, 5] as $weekday) {
        ServicePeriod::factory()->for($team)->on($weekday)->between('17:00:00', '21:00:00')->create();
    }
    ServicePeriod::factory()->for($team)->on(6)->between('17:00:00', '22:00:00')->create();

    ClosedDate::factory()->for($team)->create(['date' => '2026-12-25', 'reason' => '聖誕節']);

    return ['team' => $team, ...$tables];
}
