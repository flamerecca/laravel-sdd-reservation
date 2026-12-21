<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Enums\SeatingType;
use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $team_id
 * @property string $reference_code
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int $party_size
 * @property SeatingType $seating_type
 * @property string $guest_name
 * @property string $guest_phone
 * @property string|null $guest_email
 * @property string|null $notes
 * @property ReservationStatus $status
 * @property Carbon|null $cancelled_at
 */
#[Fillable(['team_id', 'reference_code', 'starts_at', 'ends_at', 'party_size', 'seating_type', 'guest_name', 'guest_phone', 'guest_email', 'notes', 'status', 'cancelled_at'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'seating_type' => SeatingType::class,
            'status' => ReservationStatus::class,
        ];
    }

    /**
     * Newest entry first.
     *
     * @return HasMany<ReservationHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ReservationHistory::class)->latest('id');
    }

    /**
     * Keep the digits and a leading plus so the same phone written differently compares equal.
     */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/[^\d+]/', '', $phone) ?? $phone;
    }

    /**
     * Hide the middle of the phone: ten digit numbers keep the first and last three digits.
     */
    public function maskedPhone(): string
    {
        $phone = $this->guest_phone;
        $length = strlen($phone);

        if ($length < 7) {
            return str_repeat('*', $length);
        }

        $kept = 3;

        return substr($phone, 0, $kept).str_repeat('*', 4).substr($phone, -$kept);
    }

    /**
     * @param  Builder<Reservation>  $query
     */
    #[Scope]
    protected function occupyingTables(Builder $query): void
    {
        $query->whereIn('status', ReservationStatus::occupying());
    }

    /**
     * @param  Builder<Reservation>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('starts_at', '<', $end->clone()->utc())
            ->where('ends_at', '>', $start->clone()->utc());
    }

    /**
     * @return BelongsToMany<DiningTable, $this>
     */
    public function diningTables(): BelongsToMany
    {
        return $this->belongsToMany(DiningTable::class, 'reservation_tables')
            ->withPivot('team_id');
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
