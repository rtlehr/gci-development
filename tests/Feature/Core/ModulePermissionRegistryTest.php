<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModulePermissionRegistry;
use App\Http\Controllers\PermissionController;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->permissionRoot = storage_path('framework/testing/module-permissions-'.uniqid());
    File::ensureDirectoryExists($this->permissionRoot.'/permission-fixture');
    $this->writeManifest = function (array $entries) {
        File::put($this->permissionRoot.'/permission-fixture/module.json', json_encode([
            'manifest_version' => 2, 'id' => 'permission-fixture', 'name' => 'Permission Fixture',
            'version' => '1.0.0', 'core' => '^1.0.0', 'namespace' => 'Insite\\Modules\\PermissionFixture',
            'provider' => 'Insite\\Modules\\PermissionFixture\\Provider', 'publisher' => 'Test',
            'permissions' => $entries,
        ], JSON_THROW_ON_ERROR));
    };
    ($this->writeManifest)([['id' => 'permission-fixture.view', 'label' => 'View Fixture']]);
    $this->registry = new ModulePermissionRegistry(new ModuleCatalog($this->permissionRoot));
});

afterEach(function () {
    File::deleteDirectory($this->permissionRoot);
});

it('previews permissions without changing the database or loading module code', function () {
    expect($this->registry->preview('permission-fixture')[0]['action'])->toBe('create');
    $this->assertDatabaseMissing('permissions', ['name' => 'permission-fixture.view']);
    expect(class_exists('Insite\\Modules\\PermissionFixture\\Provider', false))->toBeFalse();
});

it('registers inactive module permissions without grants and is idempotent', function () {
    $this->registry->register('permission-fixture');
    $permission = Permission::where('name', 'permission-fixture.view')->firstOrFail();
    expect($permission->module_owner)->toBe('permission-fixture')
        ->and((bool) $permission->is_locked)->toBeTrue()
        ->and($permission->roles()->count())->toBe(0)
        ->and($permission->users()->count())->toBe(0)
        ->and($this->registry->register('permission-fixture')[0]['action'])->toBe('unchanged');
    expect($this->registry->preview('permission-fixture')[0]['action'])->toBe('unchanged');
    expect(Permission::where('name', $permission->name)->count())->toBe(1);
});

it('corrects changed permission flags without treating equivalent booleans as changes', function () {
    $this->registry->register('permission-fixture');
    $permission = Permission::where('name', 'permission-fixture.view')->firstOrFail();
    $permission->forceFill(['is_system' => true, 'is_locked' => false])->save();
    expect($this->registry->preview('permission-fixture')[0]['action'])->toBe('update');
    expect($this->registry->register('permission-fixture')[0]['action'])->toBe('update');
    expect((bool) $permission->fresh()->is_system)->toBeFalse()
        ->and((bool) $permission->fresh()->is_locked)->toBeTrue();
    expect($this->registry->register('permission-fixture')[0]['action'])->toBe('unchanged');
});

it('preserves role and direct assignments when refreshing metadata', function () {
    $this->registry->register('permission-fixture');
    $permission = Permission::where('name', 'permission-fixture.view')->firstOrFail();
    $role = Role::create(['name' => 'fixture-role']);
    $user = User::factory()->create();
    $role->permissions()->attach($permission->id);
    $user->permissions()->attach($permission->id);
    ($this->writeManifest)([['id' => $permission->name, 'label' => 'Updated label']]);
    expect($this->registry->register('permission-fixture')[0]['action'])->toBe('update');
    expect($permission->fresh()->label)->toBe('Updated label')
        ->and($role->permissions()->first()->id)->toBe($permission->id)
        ->and($user->permissions()->first()->id)->toBe($permission->id);
    ($this->writeManifest)([]);
    $this->registry->register('permission-fixture');
    expect($permission->fresh())->not->toBeNull();
    expect($role->permissions()->count())->toBe(1);
});

it('rejects existing unowned permissions before writing any rows', function () {
    Permission::create(['name' => 'PERMISSION-FIXTURE.manage', 'label' => 'Existing']);
    ($this->writeManifest)([
        ['id' => 'permission-fixture.view', 'label' => 'View'],
        ['id' => 'permission-fixture.manage', 'label' => 'Manage'],
    ]);
    expect(fn () => $this->registry->register('permission-fixture'))->toThrow(InvalidArgumentException::class, 'Permission conflict');
    $this->assertDatabaseMissing('permissions', ['name' => 'permission-fixture.view']);
    $this->assertDatabaseHas('permissions', ['label' => 'Existing']);
});

it('rejects permissions owned by a different module', function () {
    $permission = new Permission;
    $permission->forceFill(['name' => 'permission-fixture.view', 'module_owner' => 'different-module'])->save();
    expect(fn () => $this->registry->preview('permission-fixture'))->toThrow(InvalidArgumentException::class, 'Permission conflict');
});

it('protects registered permissions from generic administrative edits and deletion', function () {
    $this->registry->register('permission-fixture');
    $permission = Permission::where('name', 'permission-fixture.view')->firstOrFail();
    $permission->forceFill(['is_locked' => false])->save();
    $controller = app(PermissionController::class);
    $controller->update(Request::create('/', 'PUT', ['name' => 'renamed']), $permission);
    $controller->destroy($permission);
    expect($permission->fresh()->name)->toBe('permission-fixture.view');
});

it('supports explicit command preview and application', function () {
    $this->app->instance(ModuleCatalog::class, new ModuleCatalog($this->permissionRoot));
    $this->artisan('insite:modules:permissions', ['module' => 'permission-fixture'])->assertSuccessful();
    $this->assertDatabaseMissing('permissions', ['name' => 'permission-fixture.view']);
    $this->artisan('insite:modules:permissions', ['module' => 'permission-fixture', '--apply' => true, '--force' => true])->assertSuccessful();
    $this->assertDatabaseHas('permissions', ['name' => 'permission-fixture.view', 'module_owner' => 'permission-fixture']);
});
