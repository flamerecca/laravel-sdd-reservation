<?php

namespace Database\Factories;

use App\Models\DiningTable;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiningTable>
 */
class DiningTableFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'label' => 'T'.fake()->unique()->numberBetween(1, 9999),
            'capacity' => 4,
            'combine_group' => null,
            'is_active' => true,
        ];
    }

    public function seats(int $capacity): static
    {
        return $this->state(fn () => ['capacity' => $capacity]);
    }

    public function inGroup(string $group): static
    {
        return $this->state(fn () => ['combine_group' => $group]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
