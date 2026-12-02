<?php

use App\Core\Modules\ModuleManifest;

function phase6Manifest(array $overrides = []): string
{
    return json_encode(array_replace([
        'manifest_version' => 2,
        'id' => 'hello-world',
        'name' => 'Hello World',
        'version' => '1.0.0',
        'core' => '^1.0.0',
        'requires' => (object) [],
        'namespace' => 'Insite\\Modules\\HelloWorld',
        'provider' => 'Insite\\Modules\\HelloWorld\\HelloWorldServiceProvider',
        'publisher' => 'Insite',
    ], $overrides), JSON_THROW_ON_ERROR);
}

it('preserves legacy module metadata', function () {
    foreach (['demo', 'positions'] as $id) {
        $module = ModuleManifest::parse(file_get_contents(dirname(__DIR__, 3).'/modules/'.$id.'/module.json'));
        expect($module['id'])->toBe($id)
            ->and($module['manifest_version'])->toBe(1)
            ->and($module['metadata'])->toBe([]);
    }
});

it('parses version two metadata without loading the provider', function () {
    $module = ModuleManifest::parse(phase6Manifest([
        'settings' => (object) ['welcome_message' => (object) ['type' => 'string', 'label' => 'Welcome', 'permission' => 'hello-world.view', 'default' => 'Hello']],
        'permissions' => [['id' => 'hello-world.view', 'label' => 'View Hello World']],
    ]));
    expect($module['manifest_version'])->toBe(2)
        ->and($module['metadata']['namespace'])->toBe('Insite\\Modules\\HelloWorld')
        ->and($module['metadata']['settings']->welcome_message->default)->toBe('Hello')
        ->and(class_exists($module['provider'], false))->toBeFalse();
});

it('rejects malformed or unsupported version two manifests', function (array $overrides) {
    expect(fn () => ModuleManifest::parse(phase6Manifest($overrides)))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'unknown version' => [['manifest_version' => 3]],
    'string version' => [['manifest_version' => '2']],
    'null version' => [['manifest_version' => null]],
    'missing publisher' => [['publisher' => null]],
    'missing core' => [['core' => null]],
    'foreign provider' => [['provider' => 'Insite\\Modules\\Demo\\DemoServiceProvider']],
    'invalid namespace' => [['namespace' => 'Insite\\Modules\\1Hello']],
    'invalid provider segment' => [['provider' => 'Insite\\Modules\\HelloWorld\\1Provider']],
    'dependency list' => [['requires' => []]],
    'self dependency' => [['requires' => ['hello-world' => '^1.0.0']]],
    'invalid settings' => [['settings' => []]],
    'invalid permissions' => [['permissions' => ['hello-world.view']]],
    'invalid routes' => [['routes' => (object) []]],
    'unknown field' => [['publiser' => 'Insite']],
]);

it('rejects non-object JSON', function () {
    expect(fn () => ModuleManifest::parse('[]'))->toThrow(InvalidArgumentException::class);
});

it('rejects invalid module permission declarations', function (array $permissions) {
    expect(fn () => ModuleManifest::parse(phase6Manifest(['permissions' => $permissions])))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'foreign namespace' => [[['id' => 'positions.view', 'label' => 'View']]],
    'core permission' => [[['id' => 'view_admin', 'label' => 'View']]],
    'uppercase action' => [[['id' => 'hello-world.View', 'label' => 'View']]],
    'missing label' => [[['id' => 'hello-world.view']]],
    'empty label' => [[['id' => 'hello-world.view', 'label' => ' ']]],
    'automatic grant' => [[['id' => 'hello-world.view', 'label' => 'View', 'roles' => ['admin']]]],
    'duplicate' => [[['id' => 'hello-world.view', 'label' => 'View'], ['id' => 'hello-world.view', 'label' => 'Other']]],
]);

it('accepts module owned navigation declarations', function () {
    $entry = ['id' => 'hello-world.main', 'label' => 'Hello World', 'route' => 'hello-world.index', 'placement' => 'portal', 'permission' => 'hello-world.view', 'icon' => 'Package', 'order' => 100];
    $module = ModuleManifest::parse(phase6Manifest([
        'permissions' => [['id' => 'hello-world.view', 'label' => 'View']], 'navigation' => [$entry],
    ]));
    expect($module['metadata']['navigation'][0]->id)->toBe('hello-world.main');
});

it('rejects invalid module navigation declarations', function (array $override) {
    $entry = ['id' => 'hello-world.main', 'label' => 'Hello World', 'route' => 'hello-world.index', 'placement' => 'portal', 'permission' => 'hello-world.view'];
    expect(fn () => ModuleManifest::parse(phase6Manifest([
        'permissions' => [['id' => 'hello-world.view', 'label' => 'View']], 'navigation' => [array_replace($entry, $override)],
    ])))->toThrow(InvalidArgumentException::class);
})->with([
    'foreign id' => [['id' => 'positions.main']],
    'core route' => [['route' => 'admin.index']],
    'foreign permission' => [['permission' => 'view_admin']],
    'undeclared permission' => [['permission' => 'hello-world.manage']],
    'invalid placement' => [['placement' => 'public']],
    'unknown icon' => [['icon' => 'Unknown']],
    'negative order' => [['order' => -1]],
    'raw url' => [['href' => 'https://example.org']],
]);

it('rejects duplicate navigation identifiers and destinations', function () {
    $entry = ['id' => 'hello-world.main', 'label' => 'Hello World', 'route' => 'hello-world.index', 'placement' => 'portal', 'permission' => 'hello-world.view'];
    foreach ([$entry, array_replace($entry, ['id' => 'hello-world.other'])] as $duplicate) {
        expect(fn () => ModuleManifest::parse(phase6Manifest([
            'permissions' => [['id' => 'hello-world.view', 'label' => 'View']], 'navigation' => [$entry, $duplicate],
        ])))->toThrow(InvalidArgumentException::class);
    }
});

it('rejects invalid module setting contracts', function (array $override) {
    $definition = ['type' => 'string', 'label' => 'Welcome', 'permission' => 'hello-world.manage', 'default' => 'Hello'];
    expect(fn () => ModuleManifest::parse(phase6Manifest([
        'permissions' => [['id' => 'hello-world.manage', 'label' => 'Manage']],
        'settings' => (object) ['welcome' => array_replace($definition, $override)],
    ])))->toThrow(InvalidArgumentException::class);
})->with([
    'foreign permission' => [['permission' => 'positions.manage']],
    'undeclared permission' => [['permission' => 'hello-world.view']],
    'unknown type' => [['type' => 'object']],
    'wrong default type' => [['default' => 12]],
    'secret default' => [['sensitive' => true]],
    'invalid flag' => [['required' => 'true']],
    'invalid length' => [['max_length' => 0]],
    'required blank default' => [['required' => true, 'default' => ' ']],
    'invalid options' => [['type' => 'select', 'options' => ['Hello', 'Hello']]],
    'invalid integer range' => [['type' => 'integer', 'default' => 5, 'min' => 10, 'max' => 1]],
]);

it('accepts a versioned module frontend page contract', function () {
    $module = ModuleManifest::parse(phase6Manifest([
        'permissions' => [['id' => 'hello-world.view', 'label' => 'View']],
        'frontend' => ['api_version' => 1, 'pages' => ['Index' => ['layout' => 'portal', 'permission' => 'hello-world.view']]],
    ]));
    expect($module['metadata']['frontend']->pages->Index->layout)->toBe('portal');
});

it('rejects invalid frontend contracts', function (array $frontend) {
    expect(fn () => ModuleManifest::parse(phase6Manifest([
        'permissions' => [['id' => 'hello-world.view', 'label' => 'View']],
        'frontend' => (object) $frontend,
    ])))->toThrow(InvalidArgumentException::class);
})->with([
    'unsupported API' => [['api_version' => 2, 'pages' => (object) []]],
    'missing pages' => [['api_version' => 1]],
    'page list' => [['api_version' => 1, 'pages' => []]],
    'traversal' => [['api_version' => 1, 'pages' => ['../Index' => ['layout' => 'portal', 'permission' => 'hello-world.view']]]],
    'reserved filename' => [['api_version' => 1, 'pages' => ['CON' => ['layout' => 'portal', 'permission' => 'hello-world.view']]]],
    'case collision' => [['api_version' => 1, 'pages' => ['Index' => ['layout' => 'portal', 'permission' => 'hello-world.view'], 'INDEX' => ['layout' => 'portal', 'permission' => 'hello-world.view']]]],
    'unknown layout' => [['api_version' => 1, 'pages' => ['Index' => ['layout' => 'public', 'permission' => 'hello-world.view']]]],
    'foreign permission' => [['api_version' => 1, 'pages' => ['Index' => ['layout' => 'portal', 'permission' => 'view_admin']]]],
    'external asset' => [['api_version' => 1, 'pages' => ['Index' => ['layout' => 'portal', 'permission' => 'hello-world.view', 'asset' => 'https://example.org/page.js']]]],
]);
