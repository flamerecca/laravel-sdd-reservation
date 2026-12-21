<?php

namespace App\Actions\Reservations;

use App\Data\SeatingPlan;
use App\Enums\SeatingType;
use App\Models\DiningTable;
use Illuminate\Support\Collection;

class FindSeatingPlan
{
    public const MAX_TABLES = 3;

    /**
     * Pick the best seating for a party from the tables that are free.
     *
     * Single beats combined, combined beats split. Within a type the plan uses
     * the fewest tables, then the smallest total capacity, then the lowest ids.
     *
     * @param  Collection<int, DiningTable>  $freeTables
     */
    public function handle(Collection $freeTables, int $partySize): ?SeatingPlan
    {
        $tables = $freeTables->sortBy('id')->values();

        $single = $this->best($tables, $partySize, 1, 1);

        if ($single !== null) {
            return new SeatingPlan(SeatingType::Single, $single);
        }

        $combined = $tables
            ->filter(fn (DiningTable $table) => $table->combine_group !== null)
            ->groupBy('combine_group')
            ->map(fn (Collection $group) => $this->best($group->values(), $partySize, 2, self::MAX_TABLES))
            ->filter()
            ->sort(fn (Collection $a, Collection $b) => $this->compare($a, $b))
            ->first();

        if ($combined !== null) {
            return new SeatingPlan(SeatingType::Combined, $combined);
        }

        $split = $this->best($tables, $partySize, 2, self::MAX_TABLES);

        return $split === null ? null : new SeatingPlan(SeatingType::Split, $split);
    }

    /**
     * @param  Collection<int, DiningTable>  $tables
     * @return Collection<int, DiningTable>|null
     */
    private function best(Collection $tables, int $partySize, int $minTables, int $maxTables): ?Collection
    {
        $best = null;

        for ($size = $minTables; $size <= $maxTables; $size++) {
            foreach ($this->combinations($tables->all(), $size) as $combination) {
                $candidate = collect($combination);

                if ($candidate->sum('capacity') < $partySize) {
                    continue;
                }

                if ($best === null || $this->compare($candidate, $best) < 0) {
                    $best = $candidate;
                }
            }

            if ($best !== null) {
                return $best->values();
            }
        }

        return null;
    }

    /**
     * Order by fewest tables, then smallest total capacity, then lowest ids.
     *
     * @param  Collection<int, DiningTable>  $a
     * @param  Collection<int, DiningTable>  $b
     */
    private function compare(Collection $a, Collection $b): int
    {
        return [$a->count(), $a->sum('capacity'), $a->pluck('id')->all()]
            <=> [$b->count(), $b->sum('capacity'), $b->pluck('id')->all()];
    }

    /**
     * @param  array<int, DiningTable>  $items
     * @return iterable<int, array<int, DiningTable>>
     */
    private function combinations(array $items, int $size, int $start = 0): iterable
    {
        if ($size === 0) {
            yield [];

            return;
        }

        for ($i = $start; $i <= count($items) - $size; $i++) {
            foreach ($this->combinations($items, $size - 1, $i + 1) as $rest) {
                yield [$items[$i], ...$rest];
            }
        }
    }
}
