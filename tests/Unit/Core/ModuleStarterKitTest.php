<?php

use App\Core\Modules\ModuleManifest;

it('renders two independent starter manifests with distinct ownership', function () {
    $template = file_get_contents(dirname(__DIR__, 3).'/stubs/modules/starter/module.json.stub');
    foreach (['alpha-kit' => 'AlphaKit', 'beta-kit' => 'BetaKit'] as $id => $class) {
        $name = 'Starter "quoted" '.$class;
        $tokens = ['{{MODULE_ID}}' => $id, '{{MODULE_CLASS}}' => $class,
            '{{MODULE_TABLE}}' => 'insite_'.str_replace('-', '_', $id).'_records',
            '{{MODULE_NAME_JSON}}' => json_encode($name, JSON_THROW_ON_ERROR),
            '{{MODULE_ADMIN_LABEL_JSON}}' => json_encode($name.' Settings', JSON_THROW_ON_ERROR),
            '{{MODULE_PUBLISHER_JSON}}' => json_encode('Insite', JSON_THROW_ON_ERROR)];
        $manifest = ModuleManifest::parse(strtr($template, $tokens));
        expect($manifest['id'])->toBe($id)->and($manifest['name'])->toBe($name)
            ->and($manifest['requires'])->toBe([])
            ->and($manifest['provider'])->toBe('Insite\\Modules\\'.$class.'\\'.$class.'ServiceProvider')
            ->and($manifest['metadata']['permissions'][0]->id)->toBe($id.'.view')
            ->and($manifest['metadata']['frontend']->pages->Settings->permission)->toBe($id.'.manage');
    }
});

it('ships inert stubs for the declared pages, provider, migration and tests', function () {
    $root = dirname(__DIR__, 3).'/stubs/modules/starter';
    foreach (['module.json', '{{MODULE_CLASS}}ServiceProvider.php', 'routes/web.php',
        'Http/Controllers/ModuleController.php', 'Http/Requests/UpdateSettingsRequest.php',
        'Services/WelcomeService.php', 'Models/ExampleRecord.php',
        'database/migrations/{{MIGRATION_TIMESTAMP}}_create_{{MODULE_TABLE}}_table.php',
        'resources/js/pages/Index.vue', 'resources/js/pages/Settings.vue',
        'tests/Unit/ManifestTest.php', 'tests/Feature/RouteProtectionTest.php', 'README.md'] as $path) {
        expect(is_file($root.'/'.$path.'.stub'))->toBeTrue();
        if ($path !== 'README.md') {
            expect(is_file($root.'/'.$path))->toBeFalse();
        }
    }
    // The starter guide is intentionally separate from the generated module README.
    expect(is_file($root.'/README.md'))->toBeTrue();
    expect(file_get_contents($root.'/README.md'))->not->toBe(file_get_contents($root.'/README.md.stub'));
    expect(file_get_contents($root.'/routes/web.php.stub'))->toContain('insite-module:{{MODULE_ID}}', 'permission:{{MODULE_ID}}.view', 'permission:{{MODULE_ID}}.manage');
});
