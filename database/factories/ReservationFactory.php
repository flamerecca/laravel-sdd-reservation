<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Enums\SeatingType;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = Carbon::parse('2026-12-18 19:00', 'Asia/Taipei')->utc();

        return [
            'team_id' => Team::factory(),
            'reference_code' => Str::upper(Str::random(8)),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(90),
            'party_size' => 2,
            'seating_type' => SeatingType::Single,
            'guest_name' => fake()->name(),
            'guest_phone' => fake()->unique()->numerify('09########'),
            'guest_email' => null,
            'notes' => null,
            'status' => ReservationStatus::Confirmed,
            'cancelled_at' => null,
        ];
    }

    /**
     * Start the reservation at a local restaurant time, lasting the given minutes.
     */
    public function at(string $localTime, int $minutes = 90, string $timezone = 'Asia/Taipei'): static
    {
        $startsAt = Carbon::parse($localTime, $timezone)->utc();

        return $this->state(fn () => [
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($minutes),
        ]);
    }

    public function withStatus(ReservationStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    /**
     * Occupy the given tables and take the team from the first one.
     */
    public function onTables(DiningTable ...$tables): static
    {
        return $this->state(fn () => ['team_id' => $tables[0]->team_id])
            ->afterCreating(function (Reservation $reservation) use ($tables) {
                foreach ($tables as $table) {
                    $reservation->diningTables()->attach($table->id, ['team_id' => $reservation->team_id]);
                }
            });
    }
}
