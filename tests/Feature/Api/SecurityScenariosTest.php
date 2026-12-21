<?php

use App\Actions\Reservations\CreateReservation;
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

function secLookupUrl(string $code = 'AB12CD34', string $last4 = '5678', string $slug = 'sunrise-bistro'): string
{
    return "/api/v1/restaurants/{$slug}/reservations/{$code}?phone_last4={$last4}";
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function secPayload(array $overrides = []): array
{
    return array_merge([
        'starts_at' => '2026-12-18T19:00:00+08:00',
        'party_size' => 2,
        'guest_name' => '王小明',
        'guest_phone' => '0987654321',
    ], $overrides);
}

test('SEC-01 guessing the phone ending is throttled, even with correct credentials afterwards', function () {
    config(['reservation.rate_limits.lookup' => 3]);

    foreach (range(1, 3) as $_) {
        $this->getJson(secLookupUrl(last4: '0000'))->assertNotFound();
    }

    $this->getJson(secLookupUrl())
        ->assertValidResponse(429)
        ->assertHeader('Retry-After')
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/too-many-requests')
        ->assertJsonMissingPath('data');

    Carbon::setTestNow(now()->addMinutes(2));

    $this->getJson(secLookupUrl())->assertOk();
});

test('SEC-02 the rate limit is counted per source', function () {
    config(['reservation.rate_limits.lookup' => 2]);

    foreach (range(1, 3) as $_) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson(secLookupUrl(last4: '0000'));
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson(secLookupUrl())->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->getJson(secLookupUrl())->assertOk();
});

test('SEC-03 a code of another restaurant answers exactly like an unknown code', function () {
    baselineRestaurant('harbor-bistro', '港邊小館');

    $crossTenant = $this->getJson(secLookupUrl(slug: 'harbor-bistro'))->assertValidResponse(404);
    $unknown = $this->getJson(secLookupUrl('ZZZZZZZZ', slug: 'harbor-bistro'))->assertValidResponse(404);

    expect(collect($crossTenant->json())->except('instance')->all())
        ->toEqual(collect($unknown->json())->except('instance')->all());
});

test('SEC-04 a reservation cannot be cancelled through another restaurant', function () {
    baselineRestaurant('harbor-bistro', '港邊小館');

    $historiesBefore = $this->reservation->histories()->count();

    $this->deleteJson(secLookupUrl(slug: 'harbor-bistro'))->assertValidResponse(404);

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Confirmed)
        ->and($this->reservation->histories()->count())->toBe($historiesBefore);
});

test('SEC-05 resubmitting the same idempotency key creates one reservation')
    ->todo('Blocked on the open decision about idempotency keys in docs/architecture.md');

test('SEC-06 responses carry no email, team id or table numbers', function () {
    $created = $this->postJson('/api/v1/restaurants/sunrise-bistro/reservations', secPayload(['guest_email' => 'ming@example.com']))
        ->assertValidResponse(201);

    $looked = $this->getJson(secLookupUrl())->assertValidResponse(200);

    foreach ([$created, $looked] as $response) {
        expect($response->json('data'))->not->toHaveKeys(['guest_email', 'team_id', 'id', 'dining_tables'])
            ->and($response->getContent())->not->toContain('ming@example.com');
    }

    expect($looked->json('data.guest_phone'))->toBe('091****678');
});

test('SEC-07 unexpected body fields are ignored', function () {
    $other = baselineRestaurant('harbor-bistro', '港邊小館');

    $response = $this->postJson('/api/v1/restaurants/sunrise-bistro/reservations', secPayload([
        'status' => 'Seated',
        'team_id' => $other['team']->id,
        'reference_code' => 'ZZZZZZZZ',
    ]))->assertValidResponse(201);

    $created = Reservation::where('reference_code', $response->json('data.reference_code'))->firstOrFail();

    expect($created->status)->toBe(ReservationStatus::Confirmed)
        ->and($created->team_id)->toBe($this->restaurant['team']->id)
        ->and($created->reference_code)->not->toBe('ZZZZZZZZ');
});

test('SEC-08 markup in guest input is returned as plain text', function () {
    $script = '<script>alert(1)</script>';

    $this->postJson('/api/v1/restaurants/sunrise-bistro/reservations', secPayload(['guest_name' => $script, 'notes' => $script]))
        ->assertValidResponse(201)
        ->assertJsonPath('data.guest_name', $script)
        ->assertJsonPath('data.notes', $script);

    expect(Reservation::where('guest_name', $script)->exists())->toBeTrue();
});

test('SEC-08 the staff backend escapes guest input')
    ->todo('Blocked on the staff backend reservation detail page, ui/staff-backend.md');

test('SEC-09 oversized and mistyped input is a validation problem', function (array $override, string $field) {
    $this->postJson('/api/v1/restaurants/sunrise-bistro/reservations', secPayload($override))
        ->assertValidResponse(422)
        ->assertJsonStructure(['errors' => [$field]]);

    expect(Reservation::count())->toBe(1);
})->with([
    'name too long' => [['guest_name' => str_repeat('a', 101)], 'guest_name'],
    'party size is text' => [['party_size' => 'abc'], 'party_size'],
    'start is not a date' => [['starts_at' => 'not-a-date'], 'starts_at'],
]);

test('SEC-10 staff pages require a signed in user')
    ->todo('Blocked on the staff backend reservation list and detail pages');

test('SEC-11 an unexpected failure leaks no internals', function () {
    $this->mock(CreateReservation::class)
        ->shouldReceive('handle')
        ->andThrow(new RuntimeException('SQLSTATE[HY000] secret at /var/www/app/Secret.php'));

    $response = $this->postJson('/api/v1/restaurants/sunrise-bistro/reservations', secPayload())
        ->assertValidResponse(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://reservation.example.com/problems/internal-error');

    expect($response->getContent())->not->toContain('SQLSTATE')->not->toContain('Secret.php')->not->toContain('trace');
});
