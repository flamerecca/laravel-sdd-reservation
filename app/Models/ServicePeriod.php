<?php

namespace App\Models;

use Database\Factories\ServicePeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $weekday 0 is Sunday, 6 is Saturday
 * @property string $opens_at
 * @property string $closes_at
 */
#[Fillable(['team_id', 'weekday', 'opens_at', 'closes_at'])]
class ServicePeriod extends Model
{
    /** @use HasFactory<ServicePeriodFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
