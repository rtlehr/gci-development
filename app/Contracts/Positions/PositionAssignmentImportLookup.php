<?php

namespace App\Contracts\Positions;

use App\Models\Person;
use App\Models\Position;
use App\Models\PositionAssignment;

/**
 * Resolves existing Position assignments for import execution.
 * Model types remain transitional pending model ownership work.
 */
interface PositionAssignmentImportLookup
{
    public function latest(Person $person, Position $position): ?PositionAssignment;
}
