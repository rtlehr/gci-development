<?php

namespace App\Support\Positions;

/**
 * Read-only inventory of legacy schema ownership. This is not a migration runner.
 * Existing migration files must remain in Core until a separately tested rollout
 * can preserve Laravel's migration history and existing installation data.
 */
final class PositionSchemaOwnershipAudit
{
    /** @var array<string, string> Table => original Core migration filename. */
    public const POSITION_TABLES = [
        'positions' => '280_create_positions_table.php',
        'position_assignments' => '290_create_position_assignments_table.php',
        'position_activities' => '330_create_position_activities_table.php',
        'position_custom_skills' => '360_create_position_custom_skills_table.php',
        'position_custom_tasks' => '370_create_position_custom_tasks_table.php',
    ];

    /** Related schemas that must not be assumed to be exclusively Positions-owned. */
    public const SHARED_TABLES = [
        'candidates' => '300_create_candidates_table.php',
        'candidate_step_events' => '310_create_candidate_step_events_table.php',
        'job_title_skills' => '340_create_job_title_skills_table.php',
        'job_title_tasks' => '350_create_job_title_tasks_table.php',
    ];

    public function __construct(private readonly ?string $projectRoot = null) {}

    /**
     * @return array{tables: array<string, array{migration: string, category: string, exists: bool}>, module_migrations: list<string>, conflicts: list<string>}
     */
    public function inspect(): array
    {
        $root = rtrim($this->projectRoot ?? base_path(), '/\\');
        $coreDir = $root.'/database/migrations';
        $moduleDir = $root.'/modules/positions/database/migrations';
        $tables = [];
        $conflicts = [];

        foreach (['positions' => self::POSITION_TABLES, 'shared' => self::SHARED_TABLES] as $category => $mapping) {
            foreach ($mapping as $table => $migration) {
                $path = $coreDir.'/'.$migration;
                $exists = is_file($path);
                $tables[$table] = ['migration' => $migration, 'category' => $category, 'exists' => $exists];
                if (! $exists) {
                    $conflicts[] = "Original Core migration missing: {$migration}";
                }
            }
        }

        $moduleFiles = is_dir($moduleDir) ? (glob($moduleDir.'/*.php') ?: []) : [];
        sort($moduleFiles, SORT_STRING);
        foreach ($moduleFiles as $file) {
            $basename = basename($file);
            if (in_array($basename, array_merge(array_values(self::POSITION_TABLES), array_values(self::SHARED_TABLES)), true)) {
                $conflicts[] = "Migration filename already used by Core: {$basename}";
            }
            $contents = file_get_contents($file);
            if ($contents === false) {
                $conflicts[] = "Cannot inspect module migration: {$basename}";
                continue;
            }
            foreach (array_keys($tables) as $table) {
                if (preg_match('/Schema\s*::\s*create\s*\(\s*[\'"]'.preg_quote($table, '/').'[\'"]\s*,/', $contents)) {
                    $conflicts[] = "Module migration {$basename} recreates legacy table {$table}";
                }
            }
        }

        return [
            'tables' => $tables,
            'module_migrations' => array_values(array_map('basename', $moduleFiles)),
            'conflicts' => $conflicts,
        ];
    }
}
