<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move the event, actor and changed values into one JSON payload.
     *
     * The actor id is no longer a foreign key, so it survives the deletion of that user.
     */
    public function up(): void
    {
        Schema::table('reservation_histories', function (Blueprint $table) {
            $table->json('payload')->nullable()->after('reservation_id');
        });

        DB::table('reservation_histories')->orderBy('id')->each(function (object $row): void {
            DB::table('reservation_histories')->where('id', $row->id)->update(['payload' => json_encode([
                'event' => $row->event,
                'actor' => ['type' => $row->actor_type, 'id' => $row->actor_id],
                'from' => $row->from_value === null ? null : json_decode($row->from_value, true),
                'to' => $row->to_value === null ? null : json_decode($row->to_value, true),
            ])]);
        });

        Schema::table('reservation_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actor_id');
            $table->dropColumn(['event', 'actor_type', 'from_value', 'to_value']);
        });

        Schema::table('reservation_histories', function (Blueprint $table) {
            $table->json('payload')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('reservation_histories', function (Blueprint $table) {
            $table->string('event')->nullable()->after('reservation_id');
            $table->string('actor_type')->nullable()->after('event');
            $table->unsignedBigInteger('actor_id')->nullable()->after('actor_type');
            $table->json('from_value')->nullable();
            $table->json('to_value')->nullable();
        });

        DB::table('reservation_histories')->orderBy('id')->each(function (object $row): void {
            $payload = json_decode($row->payload, true);

            DB::table('reservation_histories')->where('id', $row->id)->update([
                'event' => $payload['event'],
                'actor_type' => $payload['actor']['type'],
                'actor_id' => $payload['actor']['id'],
                'from_value' => $payload['from'] === null ? null : json_encode($payload['from']),
                'to_value' => $payload['to'] === null ? null : json_encode($payload['to']),
            ]);
        });

        Schema::table('reservation_histories', function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
