<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleDependencyResolver;
use App\Core\Modules\ModuleFrontend;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->frontendRoot = storage_path('framework/testing/module-frontend-'.uniqid());
    File::ensureDirectoryExists($this->frontendRoot.'/frontend-fixture');
    File::put($this->frontendRoot.'/frontend-fixture/module.json', json_encode([
        'manifest_version' => 2, 'id' => 'frontend-fixture', 'name' => 'Frontend Fixture',
        'version' => '1.2.3', 'core' => '^1.0.0', 'namespace' => 'Insite\\Modules\\FrontendFixture',
        'provider' => 'Insite\\Modules\\FrontendFixture\\Provider', 'publisher' => 'Test',
        'permissions' => [['id' => 'frontend-fixture.view', 'label' => 'View']],
        'frontend' => ['api_version' => 1, 'pages' => [
            'Index' => ['layout' => 'portal', 'permission' => 'frontend-fixture.view'],
            'Settings' => ['layout' => 'admin', 'permission' => 'frontend-fixture.view'],
        ]],
    ], JSON_THROW_ON_ERROR));
    $this->frontendCatalog = new ModuleCatalog($this->frontendRoot);
    $this->frontend = new ModuleFrontend($this->frontendCatalog, new ModuleDependencyResolver($this->frontendCatalog, ['frontend-fixture']));
});

afterEach(function () {
    File::deleteDirectory($this->frontendRoot);
});

it('resolves a declared page into a versioned component and relative asset without loading providers', function () {
    expect($this->frontend->forUser('frontend-fixture', 'Index', true, ['access_portal', 'frontend-fixture.view']))->toBe([
        'component' => 'Modules/frontend-fixture/1.2.3/Index', 'layout' => 'portal',
        'asset' => 'frontend-fixture/1.2.3/Index.js', 'api_version' => 1,
    ])->and(class_exists('Insite\\Modules\\FrontendFixture\\Provider', false))->toBeFalse();
});

it('requires authentication and both permissions for the requested layout', function () {
    $permissions = ['access_portal', 'frontend-fixture.view'];
    expect($this->frontend->forUser('frontend-fixture', 'Index', false, $permissions))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'Index', true, ['access_portal']))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'Index', true, ['frontend-fixture.view']))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'Settings', true, $permissions))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'Settings', true, ['view_admin', 'frontend-fixture.view'])['layout'])->toBe('admin');
});

it('rejects inactive, unknown, undeclared and incorrectly cased pages', function () {
    $permissions = ['access_portal', 'frontend-fixture.view'];
    $inactive = new ModuleFrontend($this->frontendCatalog, new ModuleDependencyResolver($this->frontendCatalog, []));
    expect($inactive->forUser('frontend-fixture', 'Index', true, $permissions))->toBeNull()
        ->and($this->frontend->forUser('other', 'Index', true, $permissions))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'Missing', true, $permissions))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', 'INDEX', true, $permissions))->toBeNull()
        ->and($this->frontend->forUser('frontend-fixture', '../Index', true, $permissions))->toBeNull();
});
