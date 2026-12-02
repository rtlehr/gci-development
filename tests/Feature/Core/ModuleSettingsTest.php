<?php

use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleSettings;
use App\Models\User;
use App\Services\CurrentUserContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->settingsRoot = storage_path('framework/testing/module-settings-'.uniqid());
    foreach (['settings-one' => 'SettingsOne', 'settings-two' => 'SettingsTwo'] as $id => $namespace) {
        File::ensureDirectoryExists($this->settingsRoot.'/'.$id);
        $definitions = [
            'welcome' => ['type' => 'string', 'label' => 'Welcome', 'permission' => $id.'.manage', 'default' => 'Hello', 'max_length' => 30],
            'enabled' => ['type' => 'boolean', 'label' => 'Enabled', 'permission' => $id.'.manage', 'default' => true],
            'limit' => ['type' => 'integer', 'label' => 'Limit', 'permission' => $id.'.manage', 'default' => 5, 'min' => 0, 'max' => 10],
            'style' => ['type' => 'select', 'label' => 'Style', 'permission' => $id.'.manage', 'default' => 'standard', 'options' => ['standard', 'compact']],
            'token' => ['type' => 'string', 'label' => 'Token', 'permission' => $id.'.secrets', 'sensitive' => true, 'required' => true],
        ];
        File::put($this->settingsRoot.'/'.$id.'/module.json', json_encode([
            'manifest_version' => 2, 'id' => $id, 'name' => $namespace, 'version' => '1.0.0', 'core' => '^1.0.0',
            'namespace' => 'Insite\\Modules\\'.$namespace, 'provider' => 'Insite\\Modules\\'.$namespace.'\\Provider', 'publisher' => 'Test',
            'permissions' => [['id' => $id.'.manage', 'label' => 'Manage'], ['id' => $id.'.secrets', 'label' => 'Secrets']], 'settings' => $definitions,
        ], JSON_THROW_ON_ERROR));
    }
    $this->settingsPermissions = ['view_admin', 'settings-one.manage', 'settings-one.secrets', 'settings-two.manage'];
    $context = Mockery::mock(CurrentUserContext::class);
    $context->shouldReceive('user')->andReturn(new User);
    $context->shouldReceive('hasPermission')->andReturnUsing(fn ($permission) => in_array($permission, $this->settingsPermissions, true));
    $this->moduleSettings = new ModuleSettings(new ModuleCatalog($this->settingsRoot), $context);
});

afterEach(function () {
    File::deleteDirectory($this->settingsRoot);
});

it('reads defaults without creating rows or executing providers', function () {
    expect($this->moduleSettings->get('settings-one', 'welcome'))->toBe('Hello')
        ->and($this->moduleSettings->get('settings-one', 'enabled'))->toBeTrue()
        ->and($this->moduleSettings->missingRequired('settings-one'))->toBe(['token'])
        ->and(DB::table('module_settings')->count())->toBe(0)
        ->and(class_exists('Insite\\Modules\\SettingsOne\\Provider', false))->toBeFalse();
});

it('persists typed values independently per module even while inactive', function () {
    $this->moduleSettings->update('settings-one', ['welcome' => 'First', 'enabled' => false, 'limit' => 0, 'style' => 'compact']);
    $this->moduleSettings->update('settings-two', ['welcome' => 'Second']);
    expect($this->moduleSettings->get('settings-one', 'welcome'))->toBe('First')
        ->and($this->moduleSettings->get('settings-two', 'welcome'))->toBe('Second')
        ->and($this->moduleSettings->get('settings-one', 'enabled'))->toBeFalse()
        ->and($this->moduleSettings->get('settings-one', 'limit'))->toBe(0)
        ->and($this->moduleSettings->get('settings-one', 'style'))->toBe('compact');
    $this->moduleSettings->update('settings-one', ['welcome' => 'Changed']);
    expect(DB::table('module_settings')->count())->toBe(5);
});

it('encrypts secrets and never returns them in administration data', function () {
    $this->moduleSettings->update('settings-one', ['token' => 'private-token']);
    expect(DB::table('module_settings')->value('encrypted_value'))->not->toContain('private-token');
    expect($this->moduleSettings->get('settings-one', 'token'))->toBe('private-token')
        ->and($this->moduleSettings->missingRequired('settings-one'))->toBe([])
        ->and($this->moduleSettings->forAdministration('settings-one')['token']['value'])->toBeNull()
        ->and($this->moduleSettings->forAdministration('settings-one')['token']['has_override'])->toBeTrue();
    expect(fn () => $this->moduleSettings->reset('settings-one', 'token'))->toThrow(InvalidArgumentException::class);
});

it('rejects invalid patches atomically and never writes unknown keys', function () {
    foreach ([['limit' => '3'], ['limit' => 11], ['enabled' => 'false'], ['style' => 'other'], ['token' => ''], ['unknown' => 'x'], ['welcome' => str_repeat('a', 31)]] as $invalid) {
        expect(fn () => $this->moduleSettings->update('settings-one', $invalid + ['welcome' => 'changed']))->toThrow(InvalidArgumentException::class);
        expect(DB::table('module_settings')->count())->toBe(0);
    }
});

it('requires admin access and each individual setting permission', function () {
    $this->settingsPermissions = ['view_admin', 'settings-one.manage'];
    expect($this->moduleSettings->forAdministration('settings-one'))->not->toHaveKey('token');
    expect(fn () => $this->moduleSettings->update('settings-one', ['welcome' => 'changed', 'token' => 'secret']))->toThrow(AuthorizationException::class);
    expect(fn () => $this->moduleSettings->update('settings-two', ['welcome' => 'changed']))->toThrow(AuthorizationException::class);
    expect(DB::table('module_settings')->count())->toBe(0);
    $this->settingsPermissions = ['settings-one.manage'];
    expect(fn () => $this->moduleSettings->forAdministration('settings-one'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->moduleSettings->reset('settings-one', 'welcome'))->toThrow(AuthorizationException::class);
});

it('distinguishes an explicit nullable override from a reset to defaults', function () {
    $this->moduleSettings->update('settings-one', ['welcome' => null]);
    expect($this->moduleSettings->get('settings-one', 'welcome'))->toBeNull()
        ->and($this->moduleSettings->forAdministration('settings-one')['welcome']['has_override'])->toBeTrue();
    $this->moduleSettings->reset('settings-one', 'welcome');
    expect($this->moduleSettings->get('settings-one', 'welcome'))->toBe('Hello')
        ->and(DB::table('module_settings')->count())->toBe(0);
});
