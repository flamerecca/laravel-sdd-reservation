<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Confirmed = 'Confirmed';
    case Seated = 'Seated';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';
    case NoShow = 'NoShow';

    /**
     * Whether a reservation in this status occupies its tables.
     */
    public function occupiesTables(): bool
    {
        return match ($this) {
            self::Confirmed, self::Seated => true,
            default => false,
        };
    }

    /**
     * @return array<int, self>
     */
    public static function occupying(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->occupiesTables()));
    }
}
