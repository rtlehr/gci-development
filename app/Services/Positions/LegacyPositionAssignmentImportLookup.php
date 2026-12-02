<?php

namespace App\Services\Positions;

use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Models\Person;
use App\Models\Position;
use App\Models\PositionAssignment;

/** Host fallback for unselected Positions installations. */
final class LegacyPositionAssignmentImportLookup implements PositionAssignmentImportLookup
{
    public function latest(Person $person, Position $position): ?PositionAssignment
    {
        return PositionAssignment::query()
            ->where('person_id', $person->id)
            ->where('position_id', $position->id)
            ->orderByDesc('id')
            ->first();
    }
}
