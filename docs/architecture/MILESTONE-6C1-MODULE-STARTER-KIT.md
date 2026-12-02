# Phase 6C.1 — Module Starter Kit

Baseline: Phase 6B.6.3 including Fix 2, 512 tests / 2807 assertions (user verified). Template only; no installed module, Core runtime changes, migration execution or build required.

The stubs under `stubs/modules/starter` follow the proven frontend host and manifest contracts. They define isolated permissions, navigation, settings, controller routes, a service, example Eloquent model and anonymous migration, and two Vue pages. Core owns provider and route loading; do not register routes twice. The settings form uses the shared service and route authorization, with server validation. The sample model is independent of the welcome page. Module tests use explicit test classes; future discovery is deferred. The migration ownership metadata is descriptive, not enforced until conflict validation.

Phase 6C.2 must implement the replacement contract, reject unsafe/colliding identifiers, publish to a new directory only after validation, and test real generated files. Phase 6D will generate Hello World and verify rendering, settings persistence, permission denial and migration behavior. Keep proof fixture namespaces unique in automated tests; PHP cannot unload classes. Production trust/signing and restricted installation are later phases. Do not execute uploaded source or build it on a production server.

Verification: run `php artisan test tests/Unit/Core/ModuleStarterKitTest.php`, `php artisan insite:modules:status`, then `php artisan test`. No new module should appear. No Core build is required. Module test templates are not part of the suite until generated and explicitly invoked.

Fix 1: The inert-stub test explicitly permits the existing starter guide README.md alongside README.md.stub and verifies that they are distinct. All executable and manifest templates retain the original absence checks. No runtime changes.
