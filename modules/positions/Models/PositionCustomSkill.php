<?php

namespace Insite\Modules\Positions\Models;

use App\Models\PositionCustomSkill as LegacyPositionCustomSkill;

/**
 * Transitional module-owned entry point for the position_custom_skills table.
 * Retains the legacy model's relationships, casts, and public type contracts.
 * Do not remove the host model until all consumers use stable module contracts.
 */
class PositionCustomSkill extends LegacyPositionCustomSkill
{
    protected $table = 'position_custom_skills';
}
