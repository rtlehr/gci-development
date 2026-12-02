<?php

use App\Core\Modules\ModuleActivator;
use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModulePermissionRegistry;
use App\Core\Modules\ModuleNamespaceLoader;
use App\Models\Permission;
use App\Models\User;
use App\Services\CurrentUserContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('integrates the real proof routes with the host, navigation, permissions and inactive asset protection', function () {
    $root = storage_path('framework/testing/frontend-browser-proof-'.uniqid());
    $module = $root.'/frontend-proof';
    File::ensureDirectoryExists($module);
    try {
        File::copyDirectory(base_path('tests/Fixtures/module-frontend/frontend-proof'), $module);
        // PHP classes survive Laravel application refreshes. Give this disposable
        // copy its own namespace so it can never claim the installed proof's classes.
        $namespace = 'Insite\\Modules\\FrontendProofTest'.bin2hex(random_bytes(8));
        $manifestPath = $module.'/module.json';
        $manifest = json_decode(File::get($manifestPath), false, 512, JSON_THROW_ON_ERROR);
        $originalNamespace = $manifest->namespace;
        $manifest->namespace = $namespace;
        $manifest->provider = $namespace.'\\FrontendProofServiceProvider';
        File::put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        foreach (File::allFiles($module) as $source) {
            if ($source->getExtension() === 'php') {
                File::put($source->getPathname(), str_replace($originalNamespace, $namespace, File::get($source->getPathname())));
            }
        }
        File::ensureDirectoryExists($module.'/frontend-dist/1.0.0');
        foreach (['Index', 'Admin'] as $page) {
            // Server integration only; real Vue output is verified in the browser checklist.
            File::put($module.'/frontend-dist/1.0.0/'.$page.'.js', 'export default {};');
            File::put($module.'/frontend-dist/1.0.0/'.$page.'.css', '.proof {}');
        }
        $this->app->instance(ModuleCatalog::class, new ModuleCatalog($root));
        config()->set('insite_modules.enabled', ['frontend-proof']);
        app(ModuleActivator::class)->activate();
        expect(class_exists($manifest->provider, false))->toBeTrue();
        app(ModulePermissionRegistry::class)->register('frontend-proof');
        foreach (['access_portal', 'view_admin'] as $gate) {
            Permission::firstOrCreate(['name' => $gate], ['label' => $gate]);
        }
        $user = User::factory()->create();
        $user->permissions()->attach(Permission::whereIn('name', ['access_portal', 'view_admin', 'frontend-proof.view', 'frontend-proof.manage'])->pluck('id'));
        $this->withoutVite();
        $this->actingAs($user);
        $this->get('/portal/modules/frontend-proof')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Host')->where('modulePage.layout', 'portal')
            ->where('modulePage.component', 'Modules/frontend-proof/1.0.0/Index')
            ->where('modulePage.script', '/module-frontend-assets/frontend-proof/1.0.0/Index/js')
            ->where('moduleProps.message', 'Independent modules are working!')
            ->where('moduleProps.otherUrl', '/admin/modules/frontend-proof')
            ->has('moduleNavigation', 2));
        $this->get('/admin/modules/frontend-proof')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Host')->where('modulePage.layout', 'admin')
            ->where('modulePage.component', 'Modules/frontend-proof/1.0.0/Admin'));
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Index/js')->assertOk();
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Admin/css')->assertOk();
        $limited = User::factory()->create();
        $limited->permissions()->attach(Permission::whereIn('name', ['access_portal', 'view_admin', 'frontend-proof.view'])->pluck('id'));
        $this->actingAs($limited);
        app(CurrentUserContext::class)->forget();
        $this->get('/admin/modules/frontend-proof')->assertForbidden();
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Admin/js')->assertNotFound();
        $this->get('/portal/modules/frontend-proof')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('moduleNavigation', 1)->where('moduleNavigation.0.id', 'frontend-proof.portal'));
        config()->set('insite_modules.enabled', []);
        $this->get('/portal/modules/frontend-proof')->assertNotFound();
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Index/js')->assertNotFound();
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Index/css')->assertNotFound();
        config()->set('insite_modules.enabled', ['frontend-proof']);
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Index/js')->assertOk();
        $this->get('/module-frontend-assets/frontend-proof/1.0.0/Index/css')->assertOk();
        // Reproduce the next application boot's ownership check with a second
        // copy using the real browser module namespace. Do not execute it.
        $nextRoot = $root.'/next-catalog';
        File::copyDirectory(base_path('tests/Fixtures/module-frontend/frontend-proof'), $nextRoot.'/frontend-proof');
        $nextCatalog = new ModuleCatalog($nextRoot);
        ModuleNamespaceLoader::register(ModuleNamespaceLoader::plan($nextCatalog->all()));
        expect($nextCatalog->find('frontend-proof')['provider'])->toBe($originalNamespace.'\\FrontendProofServiceProvider');
    } finally {
        File::deleteDirectory($root);
        // Restore the normal catalog mapping for subsequent tests in this process.
        ModuleNamespaceLoader::register(ModuleNamespaceLoader::plan((new ModuleCatalog(base_path('modules')))->all()));
    }
});
