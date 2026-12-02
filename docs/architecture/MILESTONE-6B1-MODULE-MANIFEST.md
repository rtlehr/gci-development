# Phase 6B.1 — Versioned manifest foundation

`ModuleManifest::parse($json, $source)` is a pure metadata parser shared by the existing catalog and future staging validation. It does not load classes, check trust or install anything. Catalog still checks directory ownership and sorts by ID. Existing fields remain accessible; added fields are `manifest_version` and `metadata`.

Missing manifest_version means legacy v1. Explicit integer 1 is accepted. Integer 2 selects the extended contract; other values fail. Legacy manifests are unchanged. V2 requires existing id/name/version fields, core constraint, provider, publisher and namespace. Namespace is `Insite\Modules\<PHP identifier>`; provider must reside within it. Optional requires must be an object mapping module IDs to existing stable version constraints. Unknown top-level v2 fields fail. Publisher is descriptive, not proof of trust.

Example (not an installed module):

```json
{"manifest_version":2,"id":"hello-world","name":"Hello World","version":"1.0.0","core":"^1.0.0","requires":{},"namespace":"Insite\\Modules\\HelloWorld","provider":"Insite\\Modules\\HelloWorld\\HelloWorldServiceProvider","publisher":"Insite"}
```

Optional description is a string. Runtime, settings, database and frontend are reserved object sections; permissions, navigation and routes are reserved lists of objects. Nested JSON objects remain stdClass values. Only container shape is validated for these reserved sections; they are not consumed or considered safe for deployment. Each owning milestone must define and validate the detailed contract before use. No package trust, runtime compatibility, conflict detection, autoload or migration execution changes here.

## Local verification (PowerShell)

From C:\Development\Vue\IRAD after extracting the patch at the repository root:

```powershell
php artisan test tests/Unit/Core/ModuleManifestTest.php
php artisan test tests/Unit/Core/ModuleCatalogTest.php
php artisan insite:modules:status
php artisan test
```

No database migration, dependency installation or frontend rebuild is required by this patch. Confirm the previous 421 tests still pass plus 18 new cases (expected 439 total if the supplied source matches the baseline). Do not commit until verification.
