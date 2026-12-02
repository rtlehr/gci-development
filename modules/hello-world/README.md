# Module starter

Module identifier: `hello-world`. PHP namespace: `Insite\Modules\HelloWorld`.

The Portal page reads the shared settings service and demonstrates reactivity. The Admin page changes the welcome message via a permission-protected PUT route. The example model and migration demonstrate module-owned persistence; neither page needs the example table.

For trusted local development only, register permissions with `php artisan insite:modules:permissions hello-world --apply`, explicitly assign them, enable the module in the existing deployment configuration, and compile with `node scripts/build-module-frontend.mjs modules/hello-world`. Preview the module migrations with `php artisan insite:modules:migrate hello-world` before applying them in a backed-up development database. This is not the future package installer. Never build untrusted uploaded code.

Run module unit tests explicitly with `php artisan test modules/hello-world/tests/Unit`. Run feature tests explicitly with `php artisan test modules/hello-world/tests/Feature` using a dedicated test database, normal module selection, and no development auto-login. The feature test selects the module within its own test application. Test classes use `Tests\Modules\HelloWorld` rather than the runtime namespace. Global module test discovery is not yet implemented. Never copy a fixture into a live namespace during tests; use unique namespaces or process isolation. Do not run destructive migration rollback automatically.

Keep generated frontend assets out of Git; the future package builder will include compiled assets. Use only the documented shared Vue/Inertia runtime and scoped CSS. Core layouts are selected by the manifest. Do not change Core routes, permissions, navigation, or Composer mappings for this module.
