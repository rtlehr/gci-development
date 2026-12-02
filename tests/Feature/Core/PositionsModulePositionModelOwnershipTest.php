<?php

use App\Contracts\Positions\PositionImportLookup;
use App\Contracts\Positions\PositionOperations;
use App\Core\Modules\ModuleActivator;
use App\Models\Position as LegacyPosition;
use App\Services\Positions\LegacyPositionImportLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Insite\Modules\Positions\Models\Position as ModulePosition;
use Insite\Modules\Positions\Services\ModulePositionImportLookup;

uses(RefreshDatabase::class);

it('keeps the module model compatible with the existing Position type and table', function () {
    $module = new ModulePosition();
    $legacy = new LegacyPosition();

    expect($module)->toBeInstanceOf(LegacyPosition::class)
        ->and($module->getTable())->toBe('positions')
        ->and($module->getFillable())->toBe($legacy->getFillable())
        ->and($module->getCasts())->toBe($legacy->getCasts());
});

it('writes to the existing positions table through the module model without duplicating rows', function () {
    $position = ModulePosition::query()->create([
        'position_code' => 'MODEL-5C24-001',
        'job_title' => 'Module Model Compatibility',
        'status' => 'Open',
    ]);

    expect($position)->toBeInstanceOf(ModulePosition::class)
        ->and(LegacyPosition::query()->find($position->id)?->position_code)->toBe('MODEL-5C24-001')
        ->and(LegacyPosition::query()->where('position_code', 'MODEL-5C24-001')->count())->toBe(1);
});

it('uses the module model for module-owned position creation and import lookups', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    app(ModuleActivator::class)->activate();

    $position = app(PositionOperations::class)->create([
        'position_code' => 'MODEL-5C24-002',
        'job_title' => 'Module Service',
        'status' => 'Open',
    ], null);

    expect($position)->toBeInstanceOf(ModulePosition::class)
        ->toBeInstanceOf(LegacyPosition::class)
        ->and(app(PositionImportLookup::class))->toBeInstanceOf(ModulePositionImportLookup::class)
        ->and(app(PositionImportLookup::class)->position('model-5c24-002'))
        ->toBeInstanceOf(ModulePosition::class);

    $this->assertDatabaseHas('position_activities', [
        'position_id' => $position->id,
        'action' => 'created',
    ]);
});

it('retains the host model for an unselected installation import lookup', function () {
    expect(app(PositionImportLookup::class))->toBeInstanceOf(LegacyPositionImportLookup::class);

    LegacyPosition::query()->create([
        'position_code' => 'MODEL-5C24-003',
        'job_title' => 'Legacy Model',
        'status' => 'Open',
    ]);

    $position = app(PositionImportLookup::class)->position('MODEL-5C24-003');
    expect($position)->toBeInstanceOf(LegacyPosition::class)
        ->not->toBeInstanceOf(ModulePosition::class);
});
