<?php

namespace Database\Factories;

use App\Enums\ActorType;
use App\Enums\ReservationHistoryEvent;
use App\Models\Reservation;
use App\Models\ReservationHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReservationHistory>
 */
class ReservationHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => fn (array $attributes) => Reservation::query()->whereKey($attributes['reservation_id'])->value('team_id'),
            'reservation_id' => Reservation::factory(),
            'payload' => [
                'event' => ReservationHistoryEvent::Created->value,
                'actor' => ['type' => ActorType::Guest->value, 'id' => null],
                'from' => null,
                'to' => ['status' => 'Confirmed'],
            ],
        ];
    }
}
