<?php

use App\Core\Modules\ModuleActivator;
use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleDependencyResolver;
use App\Core\Modules\ModuleDeploymentPreflight;
use App\Core\Modules\ModuleNamespaceLoader;
use Composer\Autoload\ClassLoader;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->namespaceDir = storage_path('framework/testing/module-namespace-'.uniqid());
    File::ensureDirectoryExists($this->namespaceDir);
});

afterEach(function () {
    ModuleNamespaceLoader::register(ModuleNamespaceLoader::plan(app(ModuleCatalog::class)->all()));
    File::deleteDirectory($this->namespaceDir);
});

function namespaceFixture(string $root, string $id, string $name, bool $legacy = false): string
{
    $directory = $root.'/'.$id;
    File::ensureDirectoryExists($directory);
    $namespace = 'Insite\\Modules\\'.$name;
    $manifest = [
        'id' => $id, 'name' => $name, 'version' => '1.0.0',
        'provider' => $namespace.'\\Provider', 'core' => '^1.0.0',
    ];
    if (! $legacy) {
        $manifest += ['manifest_version' => 2, 'namespace' => $namespace, 'publisher' => 'Test'];
    }
    File::put($directory.'/module.json', json_encode($manifest, JSON_THROW_ON_ERROR));

    return $directory;
}

it('plans namespace ownership without executing PHP files', function () {
    $dir = namespaceFixture($this->namespaceDir, 'namespace-read-only', 'NamespaceReadOnly');
    File::put($dir.'/Provider.php', '<?php throw new RuntimeException("must not execute");');
    $catalog = new ModuleCatalog($this->namespaceDir);
    $plan = ModuleNamespaceLoader::plan($catalog->all());
    expect($plan['insite\\modules\\namespacereadonly']['root'])->toBe(realpath($dir));
    expect(class_exists('Insite\\Modules\\NamespaceReadOnly\\Provider', false))->toBeFalse();
    expect((new ModuleDeploymentPreflight($catalog))->inspect(['namespace-read-only'], '1.0.0')['order'])->toBe(['namespace-read-only']);
});

it('rejects case insensitive namespace conflicts before any provider is executed', function () {
    $dir = namespaceFixture($this->namespaceDir, 'namespace-first', 'NamespaceClash');
    File::put($dir.'/Provider.php', '<?php throw new RuntimeException("must not execute");');
    namespaceFixture($this->namespaceDir, 'namespace-second', 'namespaceclash');
    $catalog = new ModuleCatalog($this->namespaceDir);
    expect(fn () => (new ModuleActivator(app(), $catalog, new ModuleDependencyResolver($catalog, ['namespace-first'])))->activate())
        ->toThrow(InvalidArgumentException::class, 'namespace conflict');
    expect(fn () => (new ModuleDeploymentPreflight($catalog))->inspect([], '1.0.0'))
        ->toThrow(InvalidArgumentException::class, 'namespace conflict');
});

it('reserves existing legacy namespaces even when the legacy package is absent', function () {
    namespaceFixture($this->namespaceDir, 'not-demo', 'Demo');
    expect(fn () => ModuleNamespaceLoader::plan((new ModuleCatalog($this->namespaceDir))->all()))
        ->toThrow(InvalidArgumentException::class, 'namespace conflict');
});

it('detects conflicts between legacy and version two manifests', function () {
    namespaceFixture($this->namespaceDir, 'namespace-legacy', 'NamespaceLegacy', true);
    namespaceFixture($this->namespaceDir, 'namespace-new', 'NamespaceLegacy');
    expect(fn () => ModuleNamespaceLoader::plan((new ModuleCatalog($this->namespaceDir))->all()))
        ->toThrow(InvalidArgumentException::class, 'namespace conflict');
});

it('requires exact provider filename casing before loading any provider', function () {
    $dir = namespaceFixture($this->namespaceDir, 'namespace-case', 'NamespaceCase');
    File::put($dir.'/provider.php', '<?php throw new RuntimeException("must not execute");');
    $catalog = new ModuleCatalog($this->namespaceDir);
    expect(fn () => (new ModuleActivator(app(), $catalog, new ModuleDependencyResolver($catalog, ['namespace-case'])))->activate())
        ->toThrow(InvalidArgumentException::class, 'no owned source file');
});

it('loads an independently named module and nested class with an authoritative Composer loader', function () {
    $dir = namespaceFixture($this->namespaceDir, 'namespace-live-test', 'NamespaceLiveTest');
    File::ensureDirectoryExists($dir.'/Services');
    File::ensureDirectoryExists($dir.'/routes');
    File::put($dir.'/Services/Message.php', '<?php namespace Insite\\Modules\\NamespaceLiveTest\\Services; final class Message { public static function text(): string { return "module works"; } }');
    File::put($dir.'/Provider.php', '<?php namespace Insite\\Modules\\NamespaceLiveTest; final class Provider extends \\Illuminate\\Support\\ServiceProvider { public function register(): void { $this->app->instance("namespace-live-test.message", Services\\Message::text()); } }');
    File::put($dir.'/routes/web.php', '<?php \\Illuminate\\Support\\Facades\\Route::get("/_namespace-live-test", fn () => "ok")->name("namespace-live-test.health");');
    $catalog = new ModuleCatalog($this->namespaceDir);
    $authoritative = new ClassLoader;
    $authoritative->setClassMapAuthoritative(true);
    $authoritative->register(true);
    try {
        $activator = new ModuleActivator(app(), $catalog, new ModuleDependencyResolver($catalog, []));
        expect($activator->activate())->toBe([]);
        expect(class_exists('Insite\\Modules\\NamespaceLiveTest\\Provider', false))->toBeFalse();
        expect(Route::has('namespace-live-test.health'))->toBeFalse();
        $activator = new ModuleActivator(app(), $catalog, new ModuleDependencyResolver($catalog, ['namespace-live-test']));
        expect($activator->activate())->toBe(['namespace-live-test']);
        expect(app('namespace-live-test.message'))->toBe('module works');
        expect(Route::has('namespace-live-test.health'))->toBeTrue();
    } finally {
        $authoritative->unregister();
    }
});

it('maps legacy Positions classes on case sensitive filesystems without selecting the module', function () {
    $roots = ModuleNamespaceLoader::plan(app(ModuleCatalog::class)->all());
    expect(ModuleNamespaceLoader::assertProvider('Insite\\Modules\\Positions\\PositionsServiceProvider', $roots))
        ->toBe(realpath(base_path('modules/positions/PositionsServiceProvider.php')));
    expect(class_exists(\Insite\Modules\Positions\Models\Position::class))->toBeTrue();
});
