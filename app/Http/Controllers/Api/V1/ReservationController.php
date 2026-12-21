<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\FindGuestReservation;
use App\Actions\Reservations\FindNearbySlots;
use App\Data\AvailableSlot;
use App\Data\NewReservation;
use App\Enums\SeatingType;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\ReservationNotCancellableException;
use App\Exceptions\SeatingConfirmationRequiredException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateReservationRequest;
use App\Http\Requests\Api\GuestReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Http\Responses\Problem;
use App\Models\RestaurantSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class ReservationController extends Controller
{
    public function store(
        CreateReservationRequest $request,
        RestaurantSetting $slug,
        CreateReservation $createReservation,
        FindNearbySlots $findNearbySlots,
    ): JsonResponse {
        $input = new NewReservation(
            startsAt: CarbonImmutable::parse($request->string('starts_at')->toString()),
            partySize: $request->integer('party_size'),
            guestName: $request->string('guest_name')->toString(),
            guestPhone: $request->string('guest_phone')->toString(),
            guestEmail: $request->input('guest_email'),
            notes: $request->input('notes'),
            acceptedSeatingTypes: array_map(
                SeatingType::from(...),
                $request->input('accepted_seating_types', [SeatingType::Single->value]),
            ),
        );

        try {
            $reservation = $createReservation->handle($slug->team, $input);
        } catch (SeatingConfirmationRequiredException $e) {
            return Problem::make($request, 'seating-confirmation-required', '需要顧客確認座位型態', 409,
                "沒有符合的單桌，建議使用 {$e->tablesRequired} 張桌位，接受後請在 accepted_seating_types 加入 {$e->suggestedSeatingType->value} 再送出一次。",
                ['suggested_seating_type' => $e->suggestedSeatingType->value, 'tables_required' => $e->tablesRequired],
            );
        } catch (SlotUnavailableException) {
            $nearby = $findNearbySlots->handle($slug->team, $input->startsAt, $input->partySize)
                ->map(fn (AvailableSlot $slot) => AvailabilityController::present($slot, $slug->timezone))
                ->all();

            return Problem::make($request, 'slot-unavailable', '時段已被預訂', 409,
                '該時段已沒有可容納的空閒桌位，請改選附近的時段或重新查詢可訂時段。',
                ['nearby_slots' => $nearby],
            );
        }

        return (new ReservationResource($reservation))
            ->response()
            ->setStatusCode(201)
            ->header('Location', url("/api/v1/restaurants/{$slug->slug}/reservations/{$reservation->reference_code}"));
    }

    public function show(GuestReservationRequest $request, RestaurantSetting $slug, string $reference_code, FindGuestReservation $findGuestReservation): ReservationResource
    {
        return new ReservationResource(
            $findGuestReservation->handle($slug->team, $reference_code, $request->string('phone_last4')->toString()),
        );
    }

    public function destroy(
        GuestReservationRequest $request,
        RestaurantSetting $slug,
        string $reference_code,
        FindGuestReservation $findGuestReservation,
        CancelReservation $cancelReservation,
    ): ReservationResource|JsonResponse {
        $reservation = $findGuestReservation->handle($slug->team, $reference_code, $request->string('phone_last4')->toString());

        try {
            return new ReservationResource($cancelReservation->handle($reservation));
        } catch (ReservationNotCancellableException $e) {
            return Problem::make($request, 'reservation-not-cancellable', '訂位單無法取消', 409,
                "只有狀態為 Confirmed 的訂位單可以取消，目前狀態為 {$e->status->value}。");
        } catch (CancellationCutoffPassedException $e) {
            $hours = intdiv($e->cutoffMinutes, 60);

            return Problem::make($request, 'cancellation-cutoff-passed', '已超過可取消的截止時間', 403,
                "用餐時間前 {$hours} 小時內無法自行取消，請聯絡餐廳由員工代為處理。");
        }
    }
}
