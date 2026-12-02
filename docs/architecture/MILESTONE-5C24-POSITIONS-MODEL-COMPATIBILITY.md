# Phase 5C.24 — First Position Model Ownership Boundary

## Objective

Introduce a module-owned Eloquent model entry point for **Position** without moving the `positions` table, its migrations, or the widely used `App\Models\Position` class. This is a *transitional compatibility boundary*, not completed independence.

## Implementation

- `Insite\Modules\Positions\Models\Position` extends `App\Models\Position` and explicitly targets the existing `positions` table.
- `ModulePositionService::create()` now creates the module-owned model. Its host-facing `PositionOperations` interface and `update(App\Models\Position $position, ...)` contract remain unchanged.
- `ModulePositionImportLookup::position()` now queries through the module-owned model, returning it via the existing host-facing `?App\Models\Position` return type. Candidate matching continues to accept the host model base type.
- Legacy Position services and lookups remain unchanged for installations where Positions is not selected.

## Why inheritance for now?

Insite's Position type is directly referenced by host controllers, People/Candidate/Assignment relationships, factories, import operations and dashboard code. Introducing a new unrelated model immediately would break PHP type hints and Eloquent assumptions. A subclass permits a controlled migration of module entry points while retaining compatibility with existing consumers.

**Important:** This still depends on the host Position model. The module cannot yet be independently installed without Core's legacy Position model. Do not remove the host class.

## Schema and data safety

- No migration files moved or renamed.
- No database tables, indexes, foreign keys or data changed.
- No records are duplicated or copied.
- No changes to model mass-assignment rules, casts, or relationship definitions.
- Keep using the Phase 5C.23 schema audit to inform later migration ownership work.

## Verification

1. Run `php artisan test tests/Feature/Core/PositionsModulePositionModelOwnershipTest.php tests/Feature/Core/PositionsModuleWriteServiceExtractionTest.php tests/Feature/Core/PositionsModuleImportLookupBoundaryTest.php`.
2. Run `php artisan test` and `npm run build`.
3. Check module-enabled Position creation and Data Import matching. Confirm Core-only fallback still uses the host implementation.
4. Inspect `git status --short`; commit only after tests and browser checks pass.

## Next ownership decisions

1. Audit every direct `App\Models\Position` dependency, particularly Eloquent relations and factory resolution.
2. Design stable Position data contracts for Core consumers without exporting an Eloquent subclass as the long-term API.
3. Separate Position-owned relationships and Eloquent behavior, with explicit Core fallback and compatibility tests.
4. Plan migration ownership for **fresh deployments** separately from preserving the migration repository history of **existing deployments**.
5. Run enabled, unselected, and disabled-integration scenarios before any rename or removal of host models.
