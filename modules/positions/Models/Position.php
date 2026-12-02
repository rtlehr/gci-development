<?php

namespace Insite\Modules\Positions\Models;

use App\Models\Position as LegacyPosition;

/**
 * Module-owned Position entry point for the first model ownership transition.
 *
 * Extending the host model temporarily keeps existing Eloquent relationships,
 * casts and return type contracts intact. The table and historic migrations
 * remain unchanged until their ownership can be migrated safely.
 */
class Position extends LegacyPosition
{
    protected $table = 'positions';
}
