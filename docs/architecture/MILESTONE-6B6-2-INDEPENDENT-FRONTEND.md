# Phase 6B.6.2 — Independent frontend compilation

## Decision and scope

The 6B.6.1 `ModuleFrontend` descriptor retains its virtual `Modules/{id}/{version}/{page}` identity. Instead of changing the Inertia Vite resolver and Blade's explicit page-asset lookup, Core now provides a single conventional Inertia page `Modules/Host`. A module controller calls `app(ModuleFrontendAssets::class)->render($moduleId, $pageName, $props)` to render that host. It resolves the manifest and checks current module activation, identity, page permission and layout-level permission. Routes must still enforce their own authorization, including resource-specific checks. Only serializable, user-authorized props should be supplied. Module pages can use `usePage()` for existing shared data, and receive module-specific data as component props. Use named imports from `vue` and `@inertiajs/vue3`.

The host selects the declared Core layout, validates the versioned asset paths, loads the module's ES module and optional stylesheet, and renders its default-exported Vue component. It removes the stylesheet on navigation and does not display stale async results. It shows an error if the module fails to load. The ordinary Vite page resolver and Blade root template remain unchanged. This host is a client-side integration; module SSR is not supported by this milestone. Initial integration targets deployments at the web root.

## Build contract

With the same approved Node dependencies as Core, run from the repository root:

```powershell
npm run build
node scripts/build-module-frontend.mjs tests/Fixtures/module-frontend/frontend-proof
```

The first command builds Core once; the second builds only a trusted module directory using a separate Vite configuration. The fixture is outside `modules/` and has no executable provider or route. It cannot be activated yet. Expected artifacts are `frontend-dist/1.0.0/Index.js` and `Index.css` inside the fixture directory. For a future module use `node scripts/build-module-frontend.mjs modules/hello-world`. Each declared page maps to `resources/js/pages/{Page}.vue`, and the build emits exactly one ES module and optional CSS file per page. External chunks, source maps and other output files are not supported. Use scoped CSS; Core's Tailwind build does not automatically scan separately shipped Vue sources. A separate Tailwind strategy and a supported shared component API are future work. Core layouts and shared Inertia data are already reused, but arbitrary Core component imports are not part of this ABI.

The build replaces each page's imports of Vue and Inertia with named-export shims reading the versioned runtime bridge initialized by Core. This avoids duplicate framework instances. Build against the same approved dependency lock as Core; frontend API version 1 alone is not a guarantee of arbitrary framework-version compatibility. Module bundles may include other approved dependencies subject to package review. The CLI is for trusted developer workspaces, not server-side compilation of uploaded packages. Generated `frontend-dist` files are ignored by Git and must be included explicitly in future distributable packages. Do not rebuild a live installed module in place or reuse a released version for different executable bytes. Build and publish a new version through controlled deployment. Replacing a local build directory is not a transactional production deployment.

## Asset delivery

Core serves only authorized manifest pages from `frontend-dist/{version}/{Page}.js` or `.css` inside the installed module directory, via `/module-frontend-assets/{module}/{version}/{page}/{extension}`. Assets are outside the public directory. Current version, allowed extension, exact filename case, directory containment and symlink checks are enforced. Responses use JavaScript/CSS MIME types, private no-store cache policy and nosniff. Existing loaded code cannot be revoked from a browser; server endpoints must continue to enforce permissions and activation on each request. Module code executes with the application's browser privileges: this is not a sandbox. Signing, package verification and deployment controls remain required in later milestones.

## Verification

```powershell
php artisan optimize:clear
php artisan test tests/Feature/Core/ModuleFrontendAssetsTest.php
php artisan test tests/Feature/Core/ModuleFrontendTest.php
npm run build
node scripts/build-module-frontend.mjs tests/Fixtures/module-frontend/frontend-proof
php artisan test
```

Confirm the existing Portal and administrative pages still load. Core does not need another build after compiling the fixture. The fixture is intentionally not an installed module. Phase 6B.6.3 will add a controlled browser proof with actual module routes, authorization, reactive interaction and Inertia navigation; it will verify the compiled outputs against a running application. The build and full Laravel tests must be run on the development machine; syntax checks alone do not establish Vite or browser compatibility.
