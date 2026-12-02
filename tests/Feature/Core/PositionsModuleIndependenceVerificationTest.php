<?php

use App\Contracts\Dashboard\WorkforceDashboardProvider;
use App\Contracts\Positions\PositionAssignmentImportLookup;
use App\Contracts\Positions\PositionImportLookup;
use App\Contracts\Positions\PositionOperations;
use App\Contracts\Workforce\PersonPositionRelationships;
use App\Core\Modules\ModuleActivator;
use App\Services\PositionService;
use App\Services\Positions\LegacyPositionAssignmentImportLookup;
use App\Services\Positions\LegacyPositionImportLookup;
use App\Services\Positions\LegacyPersonPositionRelationships;
use App\Services\ProjectManagerDashboardService;
use App\Support\Positions\PositionSchemaOwnershipAudit;
use Illuminate\Support\Facades\Route;
use Insite\Modules\Positions\Http\Controllers\Portal\PositionController as ModulePortalController;
use Insite\Modules\Positions\Models\Position as ModulePosition;
use Insite\Modules\Positions\Services\ModulePersonPositionRelationships;
use Insite\Modules\Positions\Services\ModulePositionAssignmentImportLookup;
use Insite\Modules\Positions\Services\ModulePositionImportLookup;
use Insite\Modules\Positions\Services\ModulePositionService;
use Insite\Modules\Positions\Services\ModuleWorkforceDashboardService;
use Insite\Modules\Positions\Support\PositionSchemaOwnership;

it('keeps the legacy implementation matrix for unselected installations', function () {
    expect(config('insite_modules.enabled', []))->not->toContain('positions')
        ->and(app(PositionOperations::class))->toBeInstanceOf(PositionService::class)
        ->and(app(PositionImportLookup::class))->toBeInstanceOf(LegacyPositionImportLookup::class)
        ->and(app(PositionAssignmentImportLookup::class))->toBeInstanceOf(LegacyPositionAssignmentImportLookup::class)
        ->and(app(PersonPositionRelationships::class))->toBeInstanceOf(LegacyPersonPositionRelationships::class)
        ->and(app(WorkforceDashboardProvider::class))->toBeInstanceOf(ProjectManagerDashboardService::class);
});

it('resolves all five integration contracts from the activated Positions module', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    expect(app(ModuleActivator::class)->activate())->toBe(['positions'])
        ->and(app(PositionOperations::class))->toBeInstanceOf(ModulePositionService::class)
        ->and(app(PositionImportLookup::class))->toBeInstanceOf(ModulePositionImportLookup::class)
        ->and(app(PositionAssignmentImportLookup::class))->toBeInstanceOf(ModulePositionAssignmentImportLookup::class)
        ->and(app(PersonPositionRelationships::class))->toBeInstanceOf(ModulePersonPositionRelationships::class)
        ->and(app(WorkforceDashboardProvider::class))->toBeInstanceOf(ModuleWorkforceDashboardService::class);
});

it('preserves portal route names and guards when Positions takes route ownership', function () {
    $names = ['portal.positions.index', 'portal.positions.store', 'portal.positions.edit', 'portal.positions.destroy'];
    $uris = [];
    foreach ($names as $name) {
        $route = Route::getRoutes()->getByName($name);
        expect($route)->not->toBeNull();
        $uris[$name] = $route->uri();
    }

    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    app(ModuleActivator::class)->activate();

    foreach ($names as $name) {
        $route = Route::getRoutes()->getByName($name);
        expect($route->uri())->toBe($uris[$name])
            ->and($route->getControllerClass())->toBe(ModulePortalController::class)
            ->and($route->gatherMiddleware())->toContain('insite-module:positions');
    }
});

it('fails closed on a formerly active module route when Positions is subsequently unselected', function () {
    config()->set('insite_modules.enabled', ['positions']);
    config()->set('insite_modules.legacy_positions_enabled', true);
    app(ModuleActivator::class)->activate();
    config()->set('insite_modules.enabled', []);

    $this->get('/portal/positions')->assertNotFound();
});

it('reports no duplicate or missing schema migrations and retains compatibility models', function () {
    expect(app(PositionSchemaOwnershipAudit::class)->inspect()['conflicts'])->toBe([]);
    foreach (PositionSchemaOwnership::MODELS as $table => $model) {
        expect(is_subclass_of($model, \Illuminate\Database\Eloquent\Model::class))->toBeTrue()
            ->and((new $model)->getTable())->toBe($table)
            ->and(is_file(base_path('database/migrations/'.PositionSchemaOwnership::LEGACY_MIGRATIONS[$table])))->toBeTrue();
    }
    expect(is_subclass_of(ModulePosition::class, \App\Models\Position::class))->toBeTrue();
});

it('documents transitional Core dependency rather than claiming legacy-off standalone readiness', function () {
    $provider = file_get_contents((new ReflectionClass(\Insite\Modules\Positions\PositionsServiceProvider::class))->getFileName());
    expect($provider)->toContain("config('insite_modules.legacy_positions_enabled', true)")
        ->and($provider)->toContain('return;');

    // Phase 5C.26 is a verification gate. Do not treat this as a complete
    // Core-free deployment: the existing compatibility switch still matters.
});
