<?php

namespace Insite\Modules\Positions\Models;

use App\Models\PositionAssignment as LegacyPositionAssignment;

/**
 * Transitional module-owned entry point for the position_assignments table.
 * Retains the legacy model's relationships, casts, and public type contracts.
 * Do not remove the host model until all consumers use stable module contracts.
 */
class PositionAssignment extends LegacyPositionAssignment
{
    protected $table = 'position_assignments';
}
