<?php

namespace App\Enums;

enum SeatingType: string
{
    case Single = 'Single';
    case Combined = 'Combined';
    case Split = 'Split';

    /**
     * Lower is better: a single table beats combined, combined beats split.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Single => 0,
            self::Combined => 1,
            self::Split => 2,
        };
    }

    /**
     * A guest who accepts a seating type also accepts every better one.
     *
     * @param  array<int, self>  $accepted
     */
    public function isCoveredBy(array $accepted): bool
    {
        return $accepted !== [] && $this->rank() <= max(array_map(fn (self $type) => $type->rank(), $accepted));
    }
}
