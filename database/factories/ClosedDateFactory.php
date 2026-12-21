<?php

namespace Database\Factories;

use App\Models\ClosedDate;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClosedDate>
 */
class ClosedDateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'date' => fake()->dateTimeBetween('+1 week', '+1 month')->format('Y-m-d'),
            'reason' => null,
        ];
    }
}
