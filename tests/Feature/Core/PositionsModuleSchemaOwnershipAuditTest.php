<?php

use App\Models\Candidate;
use App\Models\Position;
use App\Models\PositionActivity;
use App\Models\PositionAssignment;
use App\Models\PositionCustomSkill;
use App\Models\PositionCustomTask;
use App\Support\Positions\PositionSchemaOwnershipAudit;
use Illuminate\Support\Facades\File;

it('inventories the five Position-owned legacy schema tables without moving migrations', function () {
    $result = app(PositionSchemaOwnershipAudit::class)->inspect();

    expect(array_keys(PositionSchemaOwnershipAudit::POSITION_TABLES))->toBe([
        'positions', 'position_assignments', 'position_activities',
        'position_custom_skills', 'position_custom_tasks',
    ])->and($result['conflicts'])->toBe([]);

    foreach (PositionSchemaOwnershipAudit::POSITION_TABLES as $table => $filename) {
        expect($result['tables'][$table])->toBe([
            'migration' => $filename, 'category' => 'positions', 'exists' => true,
        ]);
    }
});

it('distinguishes Candidate and Job Title schemas from the Positions aggregate', function () {
    $result = app(PositionSchemaOwnershipAudit::class)->inspect();
    expect(array_keys(PositionSchemaOwnershipAudit::SHARED_TABLES))->toBe([
        'candidates', 'candidate_step_events', 'job_title_skills', 'job_title_tasks',
    ]);
    foreach (array_keys(PositionSchemaOwnershipAudit::SHARED_TABLES) as $table) {
        expect($result['tables'][$table]['category'])->toBe('shared')
            ->and($result['tables'][$table]['exists'])->toBeTrue();
    }
});

it('detects accidental duplicate module migrations without modifying a database', function () {
    $root = storage_path('framework/testing/positions-schema-audit-'.uniqid());
    try {
        File::ensureDirectoryExists($root.'/database/migrations');
        File::ensureDirectoryExists($root.'/modules/positions/database/migrations');
        foreach (array_merge(PositionSchemaOwnershipAudit::POSITION_TABLES, PositionSchemaOwnershipAudit::SHARED_TABLES) as $filename) {
            File::put($root.'/database/migrations/'.$filename, '<?php');
        }
        File::put($root.'/modules/positions/database/migrations/999_recreate.php',
            "<?php Schema::create('positions', function () {});");
        $result = (new PositionSchemaOwnershipAudit($root))->inspect();
        expect($result['conflicts'])->toContain('Module migration 999_recreate.php recreates legacy table positions');
    } finally {
        File::deleteDirectory($root);
    }
});

it('preserves the legacy model namespaces until consumers have compatible contracts', function () {
    expect(class_exists(Position::class))->toBeTrue()
        ->and(class_exists(PositionAssignment::class))->toBeTrue()
        ->and(class_exists(PositionActivity::class))->toBeTrue()
        ->and(class_exists(PositionCustomSkill::class))->toBeTrue()
        ->and(class_exists(PositionCustomTask::class))->toBeTrue()
        ->and(class_exists(Candidate::class))->toBeTrue();
});

it('runs the read-only ownership audit command without schema changes', function () {
    $this->artisan('insite:positions:schema-audit')
        ->expectsOutputToContain('No missing legacy migrations or duplicate table-create migrations detected.')
        ->assertSuccessful();
});
