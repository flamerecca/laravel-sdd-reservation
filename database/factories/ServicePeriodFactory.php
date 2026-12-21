<?php

namespace Database\Factories;

use App\Models\ServicePeriod;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePeriod>
 */
class ServicePeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'weekday' => 5,
            'opens_at' => '17:00:00',
            'closes_at' => '21:00:00',
        ];
    }

    public function on(int $weekday): static
    {
        return $this->state(fn () => ['weekday' => $weekday]);
    }

    public function between(string $opensAt, string $closesAt): static
    {
        return $this->state(fn () => ['opens_at' => $opensAt, 'closes_at' => $closesAt]);
    }
}
