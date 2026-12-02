<?php

namespace App\Support\Positions;

use App\Contracts\Dashboard\WorkforceDashboardProvider;
use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Contracts\Positions\PositionImportLookup;
use App\Contracts\Positions\PositionOperations;
use App\Contracts\Workforce\PersonPositionRelationships;
use Insite\Modules\Positions\Support\PositionSchemaOwnership;

/**
 * Read-only, deliberately conservative release-readiness inventory.
 * No activation, configuration mutation, service resolution, or database writes.
 */
final class PositionModuleReadinessAudit
{
    public const CONTRACTS = [
        PositionOperations::class,
        PositionImportLookup::class,
        PositionAssignmentImportLookup::class,
        PersonPositionRelationships::class,
        WorkforceDashboardProvider::class,
    ];

    public function __construct(private readonly PositionSchemaOwnershipAudit $schemaAudit) {}

    /**
     * @return array{configuration: string, supported: bool, blockers: list<string>,
     *     warnings: list<string>, schema_conflicts: list<string>, manual_checks: list<string>}
     */
    public function inspect(bool $selected, bool $legacyEnabled): array
    {
        $blockers = [];
        $warnings = [];

        if ($selected && ! $legacyEnabled) {
            $configuration = 'positions-selected / legacy-disabled';
            $blockers[] = 'Unsupported: Positions service provider and module routes currently require the legacy_positions_enabled flag.';
        } elseif (! $selected && ! $legacyEnabled) {
            $configuration = 'positions-unselected / legacy-disabled';
            $blockers[] = 'Core-only deployment without legacy Positions has not passed a full deployment acceptance test.';
        } elseif ($selected) {
            $configuration = 'positions-selected / legacy-enabled';
        } else {
            $configuration = 'positions-unselected / legacy-enabled';
        }

        $schemaConflicts = $this->schemaAudit->inspect()['conflicts'];
        foreach ($schemaConflicts as $conflict) {
            $blockers[] = 'Schema: '.$conflict;
        }

        foreach (self::CONTRACTS as $contract) {
            if (! interface_exists($contract)) {
                $blockers[] = 'Missing integration contract: '.$contract;
            }
        }

        if ($selected) {
            if (! class_exists(PositionSchemaOwnership::class)) {
                $blockers[] = 'Missing module schema ownership declaration.';
            } else {
                foreach (PositionSchemaOwnership::MODELS as $table => $model) {
                    if (! class_exists($model)) {
                        $blockers[] = "Missing module model for {$table}: {$model}";
                    }
                }
            }
        }

        $warnings[] = 'Module models are compatibility subclasses of Core models, not independent model implementations.';
        $warnings[] = 'Positions-owned tables retain their original Core migration files and migration history.';
        $warnings[] = 'PositionActivity creation still uses the legacy class for Eloquent event compatibility.';
        $warnings[] = 'Shared People, Candidates and Job Title models remain intentional cross-domain dependencies.';
        $warnings[] = 'Passing this inventory alone does not authorize a production rollout or constitute standalone module independence.';

        return [
            'configuration' => $configuration,
            'supported' => $blockers === [],
            'blockers' => $blockers,
            'warnings' => $warnings,
            'schema_conflicts' => $schemaConflicts,
            'manual_checks' => [
                'Run php artisan insite:positions:schema-audit and the complete test suite.',
                'Run npm run build and check git status.',
                'Verify enabled and unselected legacy-enabled installations separately.',
                'Check route guards, role permissions, dashboards, assignments, candidates and imports.',
                'Confirm fresh-install migrations and an upgrade against a copied existing database before deployment.',
                'Record approval of the transitional model, event and legacy-flag constraints.',
            ],
        ];
    }

    public function inspectConfigured(): array
    {
        return $this->inspect(
            in_array('positions', (array) config('insite_modules.enabled', []), true),
            (bool) config('insite_modules.legacy_positions_enabled', true),
        );
    }
}
