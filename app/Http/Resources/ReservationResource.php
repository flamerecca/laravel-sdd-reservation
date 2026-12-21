<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use App\Models\RestaurantSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var RestaurantSetting $setting */
        $setting = $request->route('slug');

        return [
            'reference_code' => $this->reference_code,
            'status' => $this->status,
            'starts_at' => $this->starts_at->setTimezone($setting->timezone)->toIso8601String(),
            'ends_at' => $this->ends_at->setTimezone($setting->timezone)->toIso8601String(),
            'party_size' => $this->party_size,
            'seating_type' => $this->seating_type,
            'tables_required' => $this->diningTables->count(),
            'guest_name' => $this->guest_name,
            'guest_phone' => $this->maskedPhone(),
            'notes' => $this->notes,
            'cancelled_at' => $this->cancelled_at?->setTimezone($setting->timezone)->toIso8601String(),
            'created_at' => $this->created_at->setTimezone($setting->timezone)->toIso8601String(),
        ];
    }
}
