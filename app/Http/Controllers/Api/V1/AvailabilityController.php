<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reservations\GetAvailableSlots;
use App\Data\AvailableSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AvailabilityRequest;
use App\Models\RestaurantSetting;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    public function __invoke(AvailabilityRequest $request, RestaurantSetting $slug, GetAvailableSlots $getAvailableSlots): JsonResponse
    {
        $slots = $getAvailableSlots->handle($slug->team, $request->string('date')->toString(), $request->integer('party_size'));

        return response()->json(['data' => [
            'date' => $request->string('date')->toString(),
            'party_size' => $request->integer('party_size'),
            'timezone' => $slug->timezone,
            'slots' => $slots->map(fn (AvailableSlot $slot) => self::present($slot, $slug->timezone))->all(),
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(AvailableSlot $slot, string $timezone): array
    {
        return [
            'starts_at' => $slot->startsAt->setTimezone($timezone)->toIso8601String(),
            'ends_at' => $slot->endsAt->setTimezone($timezone)->toIso8601String(),
            'seating_type' => $slot->seatingType->value,
            'tables_required' => $slot->tablesRequired,
        ];
    }
}
