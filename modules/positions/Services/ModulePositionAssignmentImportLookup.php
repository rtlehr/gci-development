<?php

namespace Insite\Modules\Positions\Services;

use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Models\Person;
use App\Models\Position;
use App\Models\PositionAssignment;
use Insite\Modules\Positions\Models\PositionAssignment as ModulePositionAssignment;

/** Module-owned implementation for selected Positions installations. */
final class ModulePositionAssignmentImportLookup implements PositionAssignmentImportLookup
{
    public function latest(Person $person, Position $position): ?PositionAssignment
    {
        return ModulePositionAssignment::query()
            ->where('person_id', $person->id)
            ->where('position_id', $position->id)
            ->orderByDesc('id')
            ->first();
    }
}
