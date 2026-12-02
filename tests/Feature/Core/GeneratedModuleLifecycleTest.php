<?php

use App\Core\Modules\ModuleActivator;
use App\Core\Modules\ModuleCatalog;
use App\Core\Modules\ModuleGenerator;
use App\Core\Modules\ModuleMigrationPlan;
use App\Core\Modules\ModuleNamespaceLoader;
use App\Core\Modules\ModulePermissionRegistry;
use App\Core\Modules\ModuleSettings;
use App\Models\Permission;
use App\Models\User;
use App\Services\CurrentUserContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('runs the generated starter lifecycle without changing the installed module tree', function () {
    $root = storage_path('framework/testing/generated-module-'.bin2hex(random_bytes(8)));
    $id = 'starter-test-'.bin2hex(random_bytes(6));
    $originalSelection = config('insite_modules.enabled', []);
    File::ensureDirectoryExists($root.'/modules');
    try {
        $catalog = new ModuleCatalog($root.'/modules');
        $plan = (new ModuleGenerator($root.'/modules', base_path('stubs/modules/starter'), $catalog))
            ->generate($id, 'Generated Reference');
        $this->app->instance(ModuleCatalog::class, $catalog);
        config()->set('insite_modules.enabled', []);
        $registry = app(ModulePermissionRegistry::class);
        expect(array_column($registry->preview($id), 'action'))->toBe(['create', 'create']);
        $registry->register($id);
        expect(array_column($registry->register($id), 'action'))->toBe(['unchanged', 'unchanged']);
        foreach (Permission::where('module_owner', $id)->get() as $permission) {
            expect($permission->roles()->count())->toBe(0)->and($permission->users()->count())->toBe(0);
        }
        expect(app(ModuleSettings::class)->get($id, 'welcome_message'))->toBe('Welcome!');
        $dist = $plan['destination'].'/frontend-dist/1.0.0';
        File::ensureDirectoryExists($dist);
        foreach (['Index', 'Settings'] as $page) {
            // Server contract only; actual compilation and browser rendering are manual gates.
            File::put($dist.'/'.$page.'.js', 'export default {};');
            File::put($dist.'/'.$page.'.css', '.module-panel {}');
        }
        config()->set('insite_modules.enabled', [$id]);
        $migration = app(ModuleMigrationPlan::class)->inspect($id, [$id], config('insite_modules.core_version'));
        expect($migration['files'])->toHaveCount(1);
        expect($migration['files'][0])->toEndWith('_create_'.$plan['table'].'_table.php');
        // Avoid MySQL DDL inside RefreshDatabase's transaction. Actual migration
        // and model persistence are verified against the local development DB.
        app(ModuleActivator::class)->activate();
        $model = $plan['namespace'].'\\Models\\ExampleRecord';
        expect((new $model)->getTable())->toBe($plan['table']);
        foreach (['access_portal', 'view_admin'] as $gate) {
            Permission::firstOrCreate(['name' => $gate], ['label' => $gate]);
        }
        $admin = User::factory()->create();
        $admin->permissions()->attach(Permission::whereIn('name', ['access_portal', 'view_admin', $id.'.view', $id.'.manage'])->pluck('id'));
        $this->withoutVite();
        $this->actingAs($admin);
        app(CurrentUserContext::class)->forget();
        $portal = '/portal/modules/'.$id;
        $settings = '/admin/modules/'.$id;
        $this->get($portal)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Host')->where('moduleProps.title', 'Generated Reference')
            ->where('moduleProps.message', 'Welcome!')->where('modulePage.layout', 'portal')
            ->has('moduleNavigation', 2));
        $this->get($settings)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Host')->where('modulePage.layout', 'admin')
            ->where('moduleProps.message', 'Welcome!')->where('moduleProps.updateUrl', $settings));
        $this->from($settings)->put($settings, ['welcome_message' => ''])->assertSessionHasErrors('welcome_message');
        $this->put($settings, ['welcome_message' => 'Hello from a generated module!'])->assertRedirect($settings);
        $this->get($portal)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('moduleProps.message', 'Hello from a generated module!'));
        $stored = DB::table('module_settings')->where('module_id', $id)->where('setting_key', 'welcome_message')->value('encrypted_value');
        expect($stored)->toBeString()->not->toContain('Hello from a generated module!');
        $viewer = User::factory()->create();
        $viewer->permissions()->attach(Permission::whereIn('name', ['access_portal', 'view_admin', $id.'.view'])->pluck('id'));
        $this->actingAs($viewer);
        app(CurrentUserContext::class)->forget();
        $this->get($portal)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('moduleNavigation', 1)->where('moduleNavigation.0.id', $id.'.portal'));
        $this->get($settings)->assertForbidden();
        $this->put($settings, ['welcome_message' => 'Unauthorized'])->assertForbidden();
        $asset = '/module-frontend-assets/'.$id.'/1.0.0/Index/js';
        $this->get($asset)->assertOk();
        config()->set('insite_modules.enabled', []);
        $this->get($portal)->assertNotFound();
        $this->get($asset)->assertNotFound();
        config()->set('insite_modules.enabled', [$id]);
        $this->get($portal)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('moduleProps.message', 'Hello from a generated module!'));
    } finally {
        config()->set('insite_modules.enabled', $originalSelection);
        File::deleteDirectory($root);
        $catalog = new ModuleCatalog(base_path('modules'));
        $this->app->instance(ModuleCatalog::class, $catalog);
        ModuleNamespaceLoader::register(ModuleNamespaceLoader::plan($catalog->all()));
    }
});
