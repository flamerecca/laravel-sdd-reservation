<?php

namespace App\Models;

use Database\Factories\RestaurantSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property string $slug
 * @property string $timezone
 * @property int $slot_minutes
 * @property int $dining_minutes
 * @property int $min_lead_minutes
 * @property int $cancel_cutoff_minutes
 * @property int $booking_window_days
 * @property-read Team $team
 */
#[Fillable(['team_id', 'slug', 'timezone', 'slot_minutes', 'dining_minutes', 'min_lead_minutes', 'cancel_cutoff_minutes', 'booking_window_days'])]
class RestaurantSetting extends Model
{
    /** @use HasFactory<RestaurantSettingFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
