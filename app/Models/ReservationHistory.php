<?php

namespace App\Models;

use App\Enums\ActorType;
use App\Enums\ReservationHistoryEvent;
use Database\Factories\ReservationHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * An append-only record of what happened to a reservation.
 *
 * The event, actor and changed values live together in the JSON payload:
 * {"event": "...", "actor": {"type": "...", "id": null}, "from": null, "to": null}.
 *
 * @property int $id
 * @property int $team_id
 * @property int $reservation_id
 * @property array{event: string, actor: array{type: string, id: int|null}, from: array<string, mixed>|null, to: array<string, mixed>|null} $payload
 * @property Carbon $created_at
 * @property-read ReservationHistoryEvent $event
 * @property-read ActorType $actor_type
 * @property-read int|null $actor_id
 * @property-read array<string, mixed>|null $from_value
 * @property-read array<string, mixed>|null $to_value
 */
#[Fillable(['team_id', 'reservation_id', 'payload'])]
class ReservationHistory extends Model
{
    /** @use HasFactory<ReservationHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Reservation history is append-only.'));
        static::deleting(fn () => throw new LogicException('Reservation history is append-only.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    /**
     * @return Attribute<ReservationHistoryEvent, never>
     */
    protected function event(): Attribute
    {
        return Attribute::get(fn () => ReservationHistoryEvent::from($this->payload['event']));
    }

    /**
     * @return Attribute<ActorType, never>
     */
    protected function actorType(): Attribute
    {
        return Attribute::get(fn () => ActorType::from($this->payload['actor']['type']));
    }

    /**
     * @return Attribute<int|null, never>
     */
    protected function actorId(): Attribute
    {
        return Attribute::get(fn () => $this->payload['actor']['id']);
    }

    /**
     * @return Attribute<array<string, mixed>|null, never>
     */
    protected function fromValue(): Attribute
    {
        return Attribute::get(fn () => $this->payload['from']);
    }

    /**
     * @return Attribute<array<string, mixed>|null, never>
     */
    protected function toValue(): Attribute
    {
        return Attribute::get(fn () => $this->payload['to']);
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
