<?php

namespace Insite\Modules\Positions\Support;

use Insite\Modules\Positions\Models\Position;
use Insite\Modules\Positions\Models\PositionActivity;
use Insite\Modules\Positions\Models\PositionAssignment;
use Insite\Modules\Positions\Models\PositionCustomSkill;
use Insite\Modules\Positions\Models\PositionCustomTask;

/**
 * Declares intended domain ownership, not migration execution ownership.
 * Laravel's recorded Core migration filenames MUST remain unchanged for now.
 */
final class PositionSchemaOwnership
{
    public const MODELS = [
        'positions' => Position::class,
        'position_assignments' => PositionAssignment::class,
        'position_activities' => PositionActivity::class,
        'position_custom_skills' => PositionCustomSkill::class,
        'position_custom_tasks' => PositionCustomTask::class,
    ];

    public const LEGACY_MIGRATIONS = [
        'positions' => '280_create_positions_table.php',
        'position_assignments' => '290_create_position_assignments_table.php',
        'position_activities' => '330_create_position_activities_table.php',
        'position_custom_skills' => '360_create_position_custom_skills_table.php',
        'position_custom_tasks' => '370_create_position_custom_tasks_table.php',
    ];
}
