<?php

namespace Insite\Modules\Positions\Models;

use App\Models\PositionCustomTask as LegacyPositionCustomTask;

/**
 * Transitional module-owned entry point for the position_custom_tasks table.
 * Retains the legacy model's relationships, casts, and public type contracts.
 * Do not remove the host model until all consumers use stable module contracts.
 */
class PositionCustomTask extends LegacyPositionCustomTask
{
    protected $table = 'position_custom_tasks';
}
