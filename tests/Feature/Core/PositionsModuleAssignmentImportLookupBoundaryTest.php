<?php

use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Core\Modules\ModuleActivator;
use App\Models\Person;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Services\DataImport\ImportExecutionService;
use App\Services\Positions\LegacyPositionAssignmentImportLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Insite\Modules\Positions\Services\ModulePositionAssignmentImportLookup;

uses(RefreshDatabase::class);

it('resolves the most recent matching assignment through the legacy import contract', function () {
    expect(app(PositionAssignmentImportLookup::class))->toBeInstanceOf(LegacyPositionAssignmentImportLookup::class);

    $person = Person::factory()->create();
    $anotherPerson = Person::factory()->create();
    $position = Position::factory()->create();
    $anotherPosition = Position::factory()->create();

    $old = PositionAssignment::create(['person_id' => $person->id, 'position_id' => $position->id, 'start_date' => '2026-01-01']);
    $latest = PositionAssignment::create(['person_id' => $person->id, 'position_id' => $position->id, 'start_date' => '2026-02-01']);
    PositionAssignment::create(['person_id' => $anotherPerson->id, 'position_id' => $position->id, 'start_date' => '2026-03-01']);
    PositionAssignment::create(['person_id' => $person->id, 'position_id' => $anotherPosition->id, 'start_date' => '2026-04-01']);

    expect(app(PositionAssignmentImportLookup::class)->latest($person, $position)?->is($latest))->toBeTrue()
        ->and(app(PositionAssignmentImportLookup::class)->latest($anotherPerson, $anotherPosition))->toBeNull()
        ->and($old->id)->toBeLessThan($latest->id);
});

it('routes module-enabled assignment lookups to the module-owned implementation', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    app(ModuleActivator::class)->activate();

    expect(app(PositionAssignmentImportLookup::class))->toBeInstanceOf(ModulePositionAssignmentImportLookup::class)
        ->and(app(PositionAssignmentImportLookup::class))->not->toBeInstanceOf(LegacyPositionAssignmentImportLookup::class);

    $person = Person::factory()->create();
    $position = Position::factory()->create();
    $assignment = PositionAssignment::create(['person_id' => $person->id, 'position_id' => $position->id, 'start_date' => '2026-02-01']);

    expect(app(PositionAssignmentImportLookup::class)->latest($person, $position)?->is($assignment))->toBeTrue();
});

it('does not bind assignment import lookup when both Positions configurations are disabled', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', false);
    app()->offsetUnset(PositionAssignmentImportLookup::class);
    app(ModuleActivator::class)->activate();

    expect(app()->bound(PositionAssignmentImportLookup::class))->toBeFalse();
});

it('makes import execution depend on the lookup contract rather than running its own assignment lookup', function () {
    $service = new ReflectionClass(ImportExecutionService::class);
    $constructor = $service->getConstructor();
    expect($constructor)->not->toBeNull()
        ->and($constructor->getParameters()[0]->getType()?->getName())->toBe(PositionAssignmentImportLookup::class);

    $source = file_get_contents($service->getFileName());
    expect($source)->toContain('$this->assignments->latest($person, $position)')
        ->not->toContain('PositionAssignment::query()');
});
