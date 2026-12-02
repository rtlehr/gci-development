<?php

namespace Tests\Modules\HelloWorld\Feature;

use App\Core\Modules\ModuleActivator;
use Tests\TestCase;

final class RouteProtectionTest extends TestCase
{
    public function test_module_routes_are_not_public(): void
    {
        // Select the module only for this test application, not local .env.
        $original = config('insite_modules.enabled', []);
        try {
            if (! in_array('hello-world', $original, true)) {
                $this->get('/portal/modules/hello-world')->assertNotFound();
                $this->get('/admin/modules/hello-world')->assertNotFound();
                config()->set('insite_modules.enabled', [...$original, 'hello-world']);
                app(ModuleActivator::class)->activate();
            }
            $this->assertTrue(app('router')->has('hello-world.index'));
            $this->assertTrue(app('router')->has('hello-world.settings'));
            foreach (['/portal/modules/hello-world', '/admin/modules/hello-world'] as $url) {
                $this->assertContains($this->get($url)->getStatusCode(), [302, 401, 403]);
            }
        } finally {
            config()->set('insite_modules.enabled', $original);
        }
    }
}
