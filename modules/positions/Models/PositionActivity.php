<?php

namespace Insite\Modules\Positions\Models;

use App\Models\PositionActivity as LegacyPositionActivity;

/**
 * Transitional module-owned entry point for the position_activities table.
 * Retains the legacy model's relationships, casts, and public type contracts.
 * Do not remove the host model until all consumers use stable module contracts.
 */
class PositionActivity extends LegacyPositionActivity
{
    protected $table = 'position_activities';
}
