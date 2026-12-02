# Phase 6B.6.3 — Independent frontend browser proof

This local-only fixture exercises the Phase 6B.6.1 and 6B.6.2 contracts as a complete module. It is not the permanent Hello World module, a package installer, or a production-ready distribution. No Core runtime changes are needed for this milestone.

## Automated checks

Run with the fixture absent from `modules/` and `frontend-proof` absent from `INSITE_ENABLED_MODULES`. The test uses an isolated catalog, real module provider/routes, real registered permissions and dummy compiled assets to check the server integration. It does not execute Vue or verify the actual compiled output.

```powershell
php artisan optimize:clear
php artisan test tests/Feature/Core/ModuleFrontendBrowserProofTest.php
php artisan test tests/Feature/Core/ModuleFrontendAssetsTest.php
php artisan test
```

## Local browser proof

1. Confirm `APP_ENV=local` and use a development database only. The provider rejects activation outside local/testing. Save the existing `INSITE_ENABLED_MODULES` value so existing modules are not disabled accidentally. Stop the local server before changing the selection. Ensure the previous Core build exists (`npm run build` once if necessary). Record its manifest hash with `Get-FileHash public/build/manifest.json`.
2. From the repository root, copy and compile the fixture. Do not overwrite an existing `modules/frontend-proof` directory.

```powershell
if (Test-Path modules/frontend-proof) { throw 'Remove or review the existing local proof copy first.' }
Copy-Item tests/Fixtures/module-frontend/frontend-proof modules/frontend-proof -Recurse
node scripts/build-module-frontend.mjs modules/frontend-proof
Get-ChildItem modules/frontend-proof/frontend-dist/1.0.0
Get-FileHash public/build/manifest.json
php artisan insite:modules:permissions frontend-proof
php artisan insite:modules:permissions frontend-proof --apply
```

Expect Index.js, Index.css, Admin.js, Admin.css and an unchanged Core manifest hash. Do not rebuild Core after compiling the module. Review the permission preview and answer the registration prompt. Registration does not grant access.

3. In `.env`, append `frontend-proof` to the existing comma-separated `INSITE_ENABLED_MODULES` selection (or use it alone if the existing value is empty). Clear caches and check status/preflight:

```powershell
php artisan optimize:clear
php artisan insite:modules:status
php artisan insite:modules:preflight
php artisan route:list --name=frontend-proof
php artisan serve
```

Use the existing development identity flow; no password login is introduced. Assign `frontend-proof.view` and `frontend-proof.manage` to your local test user/role through existing administration. Portal access also requires `access_portal`; Admin access requires `view_admin`. For the Portal Return to Core link, the user also needs `portal_view_dashboard`. Reload after assigning permissions. No grants are created automatically by the fixture. Use a second local test user with only the portal permission and placement gate to verify denial of the admin page and asset.

4. In a browser using the production Core build (stop any Vite dev server and ensure no stale `public/hot` file remains), open `/portal/modules/frontend-proof` and `/admin/modules/frontend-proof`. Verify the Core header/sidebar, navigation, independent page CSS, increment/decrement, reactive input, and both Inertia links. Test direct refresh, back/forward and switching between the two module pages (same Inertia host, different page descriptor). Inspect DevTools Console and Network: the module scripts/styles should be requested from `/module-frontend-assets/frontend-proof/1.0.0/{Index|Admin}/{js|css}` and return success when authorized; Core navigation should not reload the entire document. Check `Get-FileHash public/build/manifest.json` again.
5. With a user lacking `frontend-proof.manage`, admin navigation should be hidden, direct admin URL should return 403, and admin asset URL should return 404. Repeat with a user lacking the portal permission if desired.
6. Stop the server, restore the original module selection in `.env`, run `php artisan optimize:clear`, and restart. Verify that both navigation entries disappear, both page URLs and asset URLs return 404 for an authenticated user, and existing Core pages work. Then stop the server and remove only the local fixture copy (`Remove-Item modules/frontend-proof -Recurse`), after verifying the directory is the temporary copy. Do not delete the tracked source fixture. The ignored local copy and generated assets must not be committed. Registered proof permission rows intentionally remain; remove the test grants through existing administration if desired. Automatic permission retirement is out of scope.

## Acceptance and limits

A successful local browser run is required before marking independent frontend integration verified. No browser upload, production installer, production deployment, module upgrade, destructive uninstall or Node-free server deployment is performed in this milestone. The fixture uses scoped CSS and the shared Vue/Inertia bridge, not a general shared UI-component ABI. The test provider is explicitly local/testing-only. A failed browser test should be investigated before starting the Starter Kit.

## Fix 1: activation selection freshness

The asset controller can be reused across requests in the integration test. Its dependency resolver previously captured the configured enabled list at construction, allowing assets to remain accessible after a configuration change. Container-managed dependency resolvers now read the current selection on every resolve. Explicit array-based resolvers retain their fixed selection for preflight and tests. The original inactive asset assertion remains, with additional CSS and reactivation checks and a resolver reuse regression test. This does not implement cross-process configuration propagation or dynamic route registration; deployment configuration changes still require the documented cache clearing and process restart.

## Fix 2: test namespace isolation

The manual browser fixture and the automated test originally shared a PHP namespace even though their source directories were different. PHP cannot unload classes when Laravel refreshes its application, so a later boot discovering the local copy could correctly reject the conflicting loaded provider. The integration test now rewrites only its disposable copy to a unique PHP namespace; module identifiers, routes, permission declarations and page assertions remain unchanged. It also checks registration of a separate catalog containing the original namespace and restores the normal module namespace map after cleanup. No runtime ownership checks are relaxed. Deactivate the manual proof before running the regression suite; the local copy can remain present for this regression check, then be moved out of `modules/` after verification.
