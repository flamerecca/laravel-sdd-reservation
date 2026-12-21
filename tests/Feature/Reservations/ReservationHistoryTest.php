<?php

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\RecordReservationHistory;
use App\Data\HistoryActor;
use App\Data\NewReservation;
use App\Enums\ActorType;
use App\Enums\ReservationHistoryEvent;
use App\Enums\ReservationStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Reservation;
use App\Models\ReservationHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00', 'Asia/Taipei'));
    $this->restaurant = baselineRestaurant();
});

function bookFor(object $test, string $start = '2026-12-18T19:00:00+08:00', int $partySize = 2): Reservation
{
    return app(CreateReservation::class)->handle($test->restaurant['team'], new NewReservation(
        startsAt: CarbonImmutable::parse($start),
        partySize: $partySize,
        guestName: '王小明',
        guestPhone: '0912345678',
    ));
}

test('HI-01 creating a reservation writes one Created entry by the guest', function () {
    $reservation = bookFor($this);

    $entry = ReservationHistory::where('reservation_id', $reservation->id)->sole();

    expect($entry->event)->toBe(ReservationHistoryEvent::Created)
        ->and($entry->actor_type)->toBe(ActorType::Guest)
        ->and($entry->actor_id)->toBeNull()
        ->and($entry->from_value)->toBeNull()
        ->and($entry->to_value)->toMatchArray(['status' => 'Confirmed', 'seating_type' => 'Single', 'tables' => ['T1'], 'party_size' => 2])
        ->and(json_encode($entry->to_value))->not->toContain('0912345678')
        ->and($entry->team_id)->toBe($this->restaurant['team']->id);
});

test('HI-03 a guest cancellation writes a StatusChanged entry', function () {
    $reservation = bookFor($this);
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));

    app(CancelReservation::class)->handle($reservation);

    $entry = ReservationHistory::where('reservation_id', $reservation->id)->latest('id')->first();

    expect(ReservationHistory::where('reservation_id', $reservation->id)->count())->toBe(2)
        ->and($entry->event)->toBe(ReservationHistoryEvent::StatusChanged)
        ->and($entry->actor_type)->toBe(ActorType::Guest)
        ->and($entry->from_value)->toBe(['status' => 'Confirmed'])
        ->and($entry->to_value)->toBe(['status' => 'Cancelled']);
});

test('a cancellation can be attributed to a staff member', function () {
    $reservation = bookFor($this);
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));

    $amy = User::factory()->create();

    app(CancelReservation::class)->handle($reservation, HistoryActor::staff($amy->id));

    $entry = ReservationHistory::where('reservation_id', $reservation->id)->latest('id')->first();

    expect($entry->actor_type)->toBe(ActorType::Staff)
        ->and($entry->actor_id)->toBe($amy->id);
});

test('HI-05 a refused booking leaves no history behind', function () {
    Reservation::factory()->at('2026-12-18 19:00')->onTables($this->restaurant['t1'], $this->restaurant['t2'], $this->restaurant['t3'])->create();
    $before = ReservationHistory::count();

    expect(fn () => bookFor($this))->toThrow(SlotUnavailableException::class)
        ->and(ReservationHistory::count())->toBe($before);
});

test('HI-05 a refused cancellation leaves no history behind', function () {
    $reservation = bookFor($this);
    $before = ReservationHistory::count();
    Carbon::setTestNow(Carbon::parse('2026-12-18 16:00', 'Asia/Taipei'));

    expect(fn () => app(CancelReservation::class)->handle($reservation))->toThrow(CancellationCutoffPassedException::class)
        ->and(ReservationHistory::count())->toBe($before)
        ->and($reservation->fresh()->status)->toBe(ReservationStatus::Confirmed);
});

test('a failure while recording history rolls the booking back', function () {
    app()->bind(RecordReservationHistory::class, fn () => new class extends RecordReservationHistory
    {
        public function handle(Reservation $reservation, ReservationHistoryEvent $event, HistoryActor $actor, ?array $from = null, ?array $to = null): ReservationHistory
        {
            throw new RuntimeException('history store is down');
        }
    });

    expect(fn () => bookFor($this))->toThrow(RuntimeException::class)
        ->and(Reservation::count())->toBe(0);
});

test('HI-06 history entries can neither be updated nor deleted', function () {
    $entry = ReservationHistory::where('reservation_id', bookFor($this)->id)->sole();

    expect(fn () => $entry->update(['payload' => [...$entry->payload, 'event' => 'StatusChanged']]))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and(ReservationHistory::count())->toBe(1)
        ->and($entry->fresh()->event)->toBe(ReservationHistoryEvent::Created);
});

test('HI-07 history survives a cancellation and reads newest first', function () {
    $reservation = bookFor($this);
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));
    app(CancelReservation::class)->handle($reservation);

    $events = $reservation->histories()->get()->pluck('event')->all();

    expect($events)->toBe([ReservationHistoryEvent::StatusChanged, ReservationHistoryEvent::Created]);
});

test('HI-08 history of another restaurant is not mixed in', function () {
    $other = baselineRestaurant('harbor-bistro', '港邊小館');
    app(CreateReservation::class)->handle($other['team'], new NewReservation(
        startsAt: CarbonImmutable::parse('2026-12-18T19:00:00+08:00'),
        partySize: 2,
        guestName: '李小華',
        guestPhone: '0922222222',
    ));
    $mine = bookFor($this);

    expect($mine->histories)->toHaveCount(1)
        ->and(ReservationHistory::where('team_id', $this->restaurant['team']->id)->count())->toBe(1);
});

test('the whole entry lives in one JSON payload column', function () {
    $reservation = bookFor($this);

    $payload = json_decode(DB::table('reservation_histories')->where('reservation_id', $reservation->id)->value('payload'), true);

    expect($payload)->toBe([
        'event' => 'Created',
        'actor' => ['type' => 'guest', 'id' => null],
        'from' => null,
        'to' => ['status' => 'Confirmed', 'seating_type' => 'Single', 'tables' => ['T1'], 'party_size' => 2],
    ]);

    foreach (['event', 'actor_type', 'actor_id', 'from_value', 'to_value'] as $column) {
        expect(Schema::hasColumn('reservation_histories', $column))->toBeFalse();
    }
});

test('the staff id stays in the entry after that user is deleted', function () {
    $reservation = bookFor($this);
    Carbon::setTestNow(Carbon::parse('2026-12-18 14:00', 'Asia/Taipei'));
    $amy = User::factory()->create();
    app(CancelReservation::class)->handle($reservation, HistoryActor::staff($amy->id));

    $amy->delete();

    $entry = ReservationHistory::where('reservation_id', $reservation->id)->latest('id')->first();

    expect($entry->actor_type)->toBe(ActorType::Staff)
        ->and($entry->actor_id)->toBe($amy->id);
});
