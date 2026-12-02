<?php

use App\Models\Position as LegacyPosition;
use App\Models\PositionActivity as LegacyActivity;
use App\Models\PositionAssignment as LegacyAssignment;
use App\Models\PositionCustomSkill as LegacySkill;
use App\Models\PositionCustomTask as LegacyTask;
use App\Support\Positions\PositionSchemaOwnershipAudit;
use Insite\Modules\Positions\Models\Position;
use Insite\Modules\Positions\Models\PositionActivity;
use Insite\Modules\Positions\Models\PositionAssignment;
use Insite\Modules\Positions\Models\PositionCustomSkill;
use Insite\Modules\Positions\Models\PositionCustomTask;
use Insite\Modules\Positions\Services\ModulePositionAssignmentImportLookup;
use Insite\Modules\Positions\Services\PositionDeletionService;
use Insite\Modules\Positions\Support\PositionSchemaOwnership;

it('declares the five position owned tables with stable legacy migration names', function () {
    expect(PositionSchemaOwnership::LEGACY_MIGRATIONS)
        ->toBe(PositionSchemaOwnershipAudit::POSITION_TABLES)
        ->and(array_keys(PositionSchemaOwnership::MODELS))
        ->toBe(array_keys(PositionSchemaOwnershipAudit::POSITION_TABLES));
});

it('exposes module owned model entry points compatible with existing host types', function () {
    foreach ([
        [Position::class, LegacyPosition::class, 'positions'],
        [PositionAssignment::class, LegacyAssignment::class, 'position_assignments'],
        [PositionActivity::class, LegacyActivity::class, 'position_activities'],
        [PositionCustomSkill::class, LegacySkill::class, 'position_custom_skills'],
        [PositionCustomTask::class, LegacyTask::class, 'position_custom_tasks'],
    ] as [$moduleModel, $legacyModel, $table]) {
        expect(is_subclass_of($moduleModel, $legacyModel))->toBeTrue()
            ->and((new $moduleModel)->getTable())->toBe($table)
            ->and((new $moduleModel)->getFillable())->toBe((new $legacyModel)->getFillable())
            ->and((new $moduleModel)->getCasts())->toBe((new $legacyModel)->getCasts());
    }
});

it('keeps existing relationships and key names on module entry points', function () {
    expect((new PositionAssignment)->position()->getRelated())->toBeInstanceOf(LegacyPosition::class)
        ->and((new PositionAssignment)->person()->getRelated())->toBeInstanceOf(\App\Models\Person::class)
        ->and((new PositionActivity)->position()->getRelated())->toBeInstanceOf(LegacyPosition::class)
        ->and((new PositionCustomSkill)->position()->getRelated())->toBeInstanceOf(LegacyPosition::class)
        ->and((new PositionCustomTask)->position()->getRelated())->toBeInstanceOf(LegacyPosition::class);
});

it('routes assignment lookups through the module owned assignment model', function () {
    $source = file_get_contents((new ReflectionClass(ModulePositionAssignmentImportLookup::class))->getFileName());
    expect($source)->toContain('ModulePositionAssignment::query()');
});

it('preserves host-model activity event observers during the compatibility transition', function () {
    $source = file_get_contents((new ReflectionClass(PositionDeletionService::class))->getFileName());
    expect($source)->toContain('use App\Models\PositionActivity;')
        ->and($source)->toContain('PositionActivity::create(');
});

it('retains original migration files and does not introduce a second table creation', function () {
    foreach (PositionSchemaOwnership::LEGACY_MIGRATIONS as $migration) {
        expect(is_file(base_path('database/migrations/'.$migration)))->toBeTrue();
    }
    expect(app(PositionSchemaOwnershipAudit::class)->inspect()['conflicts'])->toBe([]);
});
