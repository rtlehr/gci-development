<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleDependencyResolver;
use App\Core\Modules\ModuleNavigation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->navRoot = storage_path('framework/testing/module-navigation-'.uniqid());
    File::ensureDirectoryExists($this->navRoot.'/nav-fixture');
    File::put($this->navRoot.'/nav-fixture/module.json', json_encode([
        'manifest_version' => 2, 'id' => 'nav-fixture', 'name' => 'Navigation Fixture',
        'version' => '1.0.0', 'core' => '^1.0.0', 'namespace' => 'Insite\\Modules\\NavFixture',
        'provider' => 'Insite\\Modules\\NavFixture\\Provider', 'publisher' => 'Test',
        'permissions' => [['id' => 'nav-fixture.view', 'label' => 'View']],
        'navigation' => [
            ['id' => 'nav-fixture.portal', 'label' => 'Fixture', 'route' => 'nav-fixture.index', 'placement' => 'portal', 'permission' => 'nav-fixture.view', 'order' => 20],
            ['id' => 'nav-fixture.admin', 'label' => 'Admin Fixture', 'route' => 'nav-fixture.admin', 'placement' => 'admin', 'permission' => 'nav-fixture.view', 'order' => 10],
            ['id' => 'nav-fixture.missing', 'label' => 'Missing', 'route' => 'nav-fixture.missing', 'placement' => 'portal', 'permission' => 'nav-fixture.view'],
            ['id' => 'nav-fixture.foreign', 'label' => 'Foreign', 'route' => 'nav-fixture.foreign', 'placement' => 'portal', 'permission' => 'nav-fixture.view'],
            ['id' => 'nav-fixture.dynamic', 'label' => 'Dynamic', 'route' => 'nav-fixture.dynamic', 'placement' => 'portal', 'permission' => 'nav-fixture.view'],
            ['id' => 'nav-fixture.post', 'label' => 'Post', 'route' => 'nav-fixture.post', 'placement' => 'portal', 'permission' => 'nav-fixture.view'],
        ],
    ], JSON_THROW_ON_ERROR));
    Route::get('/portal/modules/nav-fixture', fn () => 'fixture')->name('nav-fixture.index');
    Route::get('/admin/modules/nav-fixture', fn () => 'fixture')->name('nav-fixture.admin');
    Route::get('/portal/foreign-fixture', fn () => 'fixture')->name('nav-fixture.foreign');
    Route::get('/portal/modules/nav-fixture/{id}', fn () => 'fixture')->name('nav-fixture.dynamic');
    Route::post('/portal/modules/nav-fixture/post', fn () => 'fixture')->name('nav-fixture.post');
    Route::getRoutes()->refreshNameLookups();
    $this->navCatalog = new ModuleCatalog($this->navRoot);
    $this->navigation = new ModuleNavigation($this->navCatalog, new ModuleDependencyResolver($this->navCatalog, ['nav-fixture']));
});

afterEach(function () {
    File::deleteDirectory($this->navRoot);
});

it('returns sorted authorized module links without executing module providers', function () {
    $entries = $this->navigation->forUser(true, ['access_portal', 'view_admin', 'nav-fixture.view']);
    expect(array_column($entries, 'id'))->toBe(['nav-fixture.admin', 'nav-fixture.portal'])
        ->and($entries[1]['href'])->toBe('/portal/modules/nav-fixture')
        ->and($entries[1]['icon'])->toBe('Package')
        ->and(class_exists('Insite\\Modules\\NavFixture\\Provider', false))->toBeFalse();
});

it('requires authentication, module permissions and placement permissions', function () {
    expect($this->navigation->forUser(false, ['access_portal', 'nav-fixture.view']))->toBe([])
        ->and($this->navigation->forUser(true, ['access_portal']))->toBe([])
        ->and($this->navigation->forUser(true, ['nav-fixture.view']))->toBe([])
        ->and(array_column($this->navigation->forUser(true, ['access_portal', 'nav-fixture.view']), 'id'))->toBe(['nav-fixture.portal'])
        ->and(array_column($this->navigation->forUser(true, ['view_admin', 'nav-fixture.view']), 'id'))->toBe(['nav-fixture.admin']);
});

it('hides inactive module navigation even when routes and permissions exist', function () {
    $inactive = new ModuleNavigation($this->navCatalog, new ModuleDependencyResolver($this->navCatalog, []));
    expect($inactive->forUser(true, ['access_portal', 'view_admin', 'nav-fixture.view']))->toBe([]);
});
