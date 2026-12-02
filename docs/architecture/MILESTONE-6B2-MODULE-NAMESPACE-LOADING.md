# Phase 6B.2 — Generic module namespace loading

## Contract

The trusted local module catalog remains the source of module identity. Version 2 manifests declare a namespace such as `Insite\Modules\FinancialManagement`, and a provider beneath that namespace. The namespace maps directly to the module directory (`modules/financial-management`), not to a directory inferred by changing case or stripping hyphens. Version 1 manifests with a provider infer their namespace from the first three provider segments; metadata-only legacy manifests need no mapping. Demo and Positions keep their existing namespaces and manifests. Their namespace names are reserved even when those packages are absent.

For example, `Insite\Modules\FinancialManagement\Services\Ledger` maps to `modules/financial-management/Services/Ledger.php`. Directory segments and filenames must match case exactly on both Windows and Linux. The class source must remain inside its module root. The loader does not follow symbolic links in class paths.

## Startup and activation

1. Resolve the selected dependency graph using the existing resolver.
2. Plan namespace ownership for every discovered local module without including PHP files. Reject duplicate namespace claims case-insensitively, including inactive packages and legacy namespace claims.
3. Verify all selected providers have an owned, correctly cased source file before loading any provider.
4. Publish the namespace map using one prepended SPL autoloader, independent of Composer's generated mappings and authoritative classmap mode. Existing Composer mappings are retained for compatibility.
5. Validate selected provider classes and their source ownership, then register providers and module routes in existing dependency order.

The deployment preflight also checks namespace ownership without executing package code. The catalog itself remains read-only. Class availability is deliberately distinct from activation: trusted installed module classes can be resolved even while a module is inactive (required by existing Positions compatibility and useful for controlled migration tooling). Only selected providers/routes are activated. Route middleware and permissions remain responsible for access control. The loader is not a PHP sandbox or a replacement for trusted code deployment; other registered autoloaders still operate normally. No uploaded/staged packages should be placed in the catalog directory until deployment is authorized. Archive security, signatures, full package ownership checks, and managed installation are later milestones.

The map is replaced rather than accumulated on application bootstrap. If a loaded named class belongs to a mapped namespace but does not match its expected file, registration fails. PHP cannot unload code; restart workers after changing module files or activation configuration and rebuild deployment caches as appropriate. Dynamic hot replacement and destructive uninstall are not supported.

## Verification

Run `php artisan test tests/Feature/Core/ModuleNamespaceLoaderTest.php`, `php artisan test tests/Feature/Core/ModuleActivationTest.php`, `php artisan test tests/Feature/Core/ModuleStartupTest.php`, `php artisan test tests/Feature/Core/ModulePreflightTest.php`, then `php artisan test`. Run `php artisan insite:modules:status` and `php artisan insite:modules:preflight` with the existing deployment selection. The test fixture creates an isolated temporary module and exercises provider registration with a separate authoritative Composer loader, not a change to the application's Composer configuration. The complete suite should also be run on Linux in deployment CI; no production Composer flags are modified by this patch.

No migrations, frontend build, module manifest edits, or Composer dependency changes are required.
