<?php

namespace App\Data;

use App\Enums\SeatingType;
use App\Models\DiningTable;
use Illuminate\Support\Collection;

final readonly class SeatingPlan
{
    /**
     * @param  Collection<int, DiningTable>  $tables
     */
    public function __construct(
        public SeatingType $seatingType,
        public Collection $tables,
    ) {}

    public function tablesRequired(): int
    {
        return $this->tables->count();
    }
}
