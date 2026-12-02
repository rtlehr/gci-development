<?php

use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Contracts\Positions\PositionImportLookup;
use App\Core\Modules\ModuleActivator;
use App\Models\Candidate;
use App\Models\DataImport;
use App\Models\DataImportRow;
use App\Models\Person;
use App\Models\Position;
use App\Models\Workflow;
use App\Services\DataImport\ImportExecutionService;
use App\Services\Positions\LegacyPositionImportLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Insite\Modules\Positions\Services\ModulePositionImportLookup;

uses(RefreshDatabase::class);

function invokeImportMatchingMethod(string $method, array $args): mixed
{
    return (new ReflectionMethod(ImportExecutionService::class, $method))
        ->invokeArgs(app(ImportExecutionService::class), $args);
}

it('uses shared Position matching during execution without creating a second position', function () {
    expect(app(PositionImportLookup::class))->toBeInstanceOf(LegacyPositionImportLookup::class);
    $position = Position::factory()->create(['position_code' => 'QA-MATCH-001']);

    $resolved = invokeImportMatchingMethod('position', [
        new DataImport(), new DataImportRow(),
        ['position.position_code' => ' qa-match-001 '],
        ['position' => 'use_existing'],
    ]);

    expect($resolved?->is($position))->toBeTrue()
        ->and(Position::query()->where('position_code', 'QA-MATCH-001')->count())->toBe(1);
});

it('refuses an execution-time position match that has not been reviewed', function () {
    Position::factory()->create(['position_code' => 'QA-MATCH-002']);

    expect(fn () => invokeImportMatchingMethod('position', [
        new DataImport(), new DataImportRow(),
        ['position.position_code' => 'QA-MATCH-002'],
        [],
    ]))->toThrow(RuntimeException::class, 'Revalidate the import');
});

it('uses shared Candidate matching and avoids duplicate Person/Position pairs', function () {
    $person = Person::factory()->create();
    $position = Position::factory()->create();
    $workflow = Workflow::query()->create(['name' => 'Execution Match Workflow', 'code' => 'qa_exec_match', 'is_active' => true, 'is_primary' => true]);
    $candidate = Candidate::query()->create([
        'person_id' => $person->id, 'position_id' => $position->id,
        'workflow_id' => $workflow->id, 'status' => 'submitted',
    ]);

    $resolved = invokeImportMatchingMethod('candidate', [
        new DataImport(), new DataImportRow(),
        ['candidate.status' => 'submitted'], ['candidate' => 'use_existing'],
        $person, $position,
    ]);

    expect($resolved?->is($candidate))->toBeTrue()
        ->and(Candidate::query()->where('person_id', $person->id)->where('position_id', $position->id)->count())->toBe(1);

    expect(fn () => invokeImportMatchingMethod('candidate', [
        new DataImport(), new DataImportRow(),
        ['candidate.status' => 'submitted'], [], $person, $position,
    ]))->toThrow(RuntimeException::class, 'Revalidate the import');
});

it('selects the module-owned lookup for execution when Positions is activated', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    app(ModuleActivator::class)->activate();

    expect(app(PositionImportLookup::class))->toBeInstanceOf(ModulePositionImportLookup::class)
        ->and(app(ImportExecutionService::class))->toBeInstanceOf(ImportExecutionService::class);

    $position = Position::factory()->create(['position_code' => 'QA-MODULE-001']);
    $resolved = invokeImportMatchingMethod('position', [
        new DataImport(), new DataImportRow(),
        ['position.position_code' => 'QA-MODULE-001'],
        ['position' => 'use_existing'],
    ]);

    expect($resolved?->is($position))->toBeTrue();
});

it('injects both import contracts into execution instead of querying for matching records directly', function () {
    $params = (new ReflectionClass(ImportExecutionService::class))->getConstructor()->getParameters();
    expect($params[0]->getType()?->getName())->toBe(PositionAssignmentImportLookup::class)
        ->and($params[1]->getType()?->getName())->toBe(PositionImportLookup::class);

    $source = file_get_contents((new ReflectionClass(ImportExecutionService::class))->getFileName());
    expect($source)->toContain('$this->positions->position(')
        ->toContain('$this->positions->candidate(');
});
