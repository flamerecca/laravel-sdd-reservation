<?php

use Illuminate\Support\Facades\Route;
use Spectator\Spectator;

/**
 * @param  array<string, mixed>  $slot
 */
function registerAvailabilityRoute(array $slot): void
{
    Route::middleware('api')->get('/api/v1/restaurants/{slug}/availability', fn (string $slug) => response()->json([
        'data' => [
            'date' => '2026-12-25',
            'party_size' => 4,
            'timezone' => 'Asia/Taipei',
            'slots' => [$slot],
        ],
    ]));
}

test('契約檔能被 Spectator 解析且合法回應通過驗證', function () {
    registerAvailabilityRoute([
        'starts_at' => '2026-12-25T18:00:00+08:00',
        'ends_at' => '2026-12-25T19:30:00+08:00',
        'seating_type' => 'Single',
        'tables_required' => 1,
    ]);
    Spectator::using('openapi.yaml');

    $this->getJson('/api/v1/restaurants/bistro/availability?date=2026-12-25&party_size=4')
        ->assertValidRequest()
        ->assertValidResponse(200);
})->skip('Superseded by tests/Feature/Api, the real routes now shadow these stub routes. Delete once approved.');

test('缺少必填欄位 tables_required 時驗證失敗', function () {
    registerAvailabilityRoute([
        'starts_at' => '2026-12-25T18:00:00+08:00',
        'ends_at' => '2026-12-25T19:30:00+08:00',
        'seating_type' => 'Single',
    ]);
    Spectator::using('openapi.yaml');

    $this->getJson('/api/v1/restaurants/bistro/availability?date=2026-12-25&party_size=4')
        ->assertInvalidResponse(200);
})->skip('Superseded by tests/Feature/Api, the real routes now shadow these stub routes. Delete once approved.');

/**
 * @param  array<string, mixed>  $body
 */
function registerCreateReservationConflict(array $body): void
{
    Route::middleware('api')->post('/api/v1/restaurants/{slug}/reservations', fn () => response()->json($body, 409, ['Content-Type' => 'application/problem+json']));
}

/**
 * @return array<string, mixed>
 */
function reservationRequestBody(): array
{
    return [
        'starts_at' => '2026-12-25T19:00:00+08:00',
        'party_size' => 8,
        'guest_name' => '王小明',
        'guest_phone' => '0912345678',
    ];
}

test('409 座位型態需確認的回應符合 oneOf 其中一支', function () {
    registerCreateReservationConflict([
        'type' => 'https://reservation.example.com/problems/seating-confirmation-required',
        'title' => '需要確認座位型態',
        'status' => 409,
        'detail' => '建議併桌',
        'suggested_seating_type' => 'Combined',
        'tables_required' => 2,
    ]);
    Spectator::using('openapi.yaml');

    $this->postJson('/api/v1/restaurants/bistro/reservations', reservationRequestBody())
        ->assertValidResponse(409);
})->skip('Superseded by tests/Feature/Api, the real routes now shadow these stub routes. Delete once approved.');

test('409 時段已被預訂缺少 nearby_slots 時驗證失敗', function () {
    registerCreateReservationConflict([
        'type' => 'https://reservation.example.com/problems/slot-unavailable',
        'title' => '時段已被預訂',
        'status' => 409,
        'detail' => '已無桌位',
    ]);
    Spectator::using('openapi.yaml');

    $this->postJson('/api/v1/restaurants/bistro/reservations', reservationRequestBody())
        ->assertInvalidResponse(409);
})->skip('Superseded by tests/Feature/Api, the real routes now shadow these stub routes. Delete once approved.');
