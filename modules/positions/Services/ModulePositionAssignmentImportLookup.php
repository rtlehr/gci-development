<?php

namespace Insite\Modules\Positions\Services;

use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Models\Person;
use App\Models\Position;
use App\Models\PositionAssignment;

/** Module-owned implementation for selected Positions installations. */
final class ModulePositionAssignmentImportLookup implements PositionAssignmentImportLookup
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
