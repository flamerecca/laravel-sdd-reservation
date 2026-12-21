<?php

use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Models\RestaurantSetting;
use Illuminate\Support\Facades\Route;

Route::bind('slug', fn (string $slug) => RestaurantSetting::with('team')->where('slug', $slug)->firstOrFail());

Route::prefix('v1/restaurants/{slug}')->group(function () {
    Route::get('availability', AvailabilityController::class)->name('api.v1.availability');
    Route::middleware('throttle:reservation-lookup')->group(function () {
        Route::get('reservations/{reference_code}', [ReservationController::class, 'show'])->name('api.v1.reservations.show');
        Route::delete('reservations/{reference_code}', [ReservationController::class, 'destroy'])->name('api.v1.reservations.destroy');
    });
    Route::post('reservations', [ReservationController::class, 'store'])->name('api.v1.reservations.store');
});
