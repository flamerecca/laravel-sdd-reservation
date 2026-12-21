<?php

namespace Database\Factories;

use App\Models\RestaurantSetting;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestaurantSetting>
 */
class RestaurantSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'slug' => fake()->unique()->slug(2),
            'timezone' => 'Asia/Taipei',
            'slot_minutes' => 30,
            'dining_minutes' => 90,
            'min_lead_minutes' => 120,
            'cancel_cutoff_minutes' => 240,
            'booking_window_days' => 60,
        ];
    }
}
