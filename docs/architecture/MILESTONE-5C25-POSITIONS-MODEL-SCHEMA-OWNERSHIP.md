# Phase 5C.25 — Position model and schema ownership boundary

## Purpose

Establish **explicit Positions aggregate ownership** without moving existing Laravel migrations, changing Eloquent relationship contracts, or touching stored data. This milestone follows 5C.23's schema audit and 5C.24's initial module Position adapter.

## Owned aggregate tables

| Table | Module-facing Eloquent entry point | Existing migration (retained in Core) |
| --- | --- | --- |
| `positions` | `Insite\Modules\Positions\Models\Position` | `280_create_positions_table.php` |
| `position_assignments` | `...\Models\PositionAssignment` | `290_create_position_assignments_table.php` |
| `position_activities` | `...\Models\PositionActivity` | `330_create_position_activities_table.php` |
| `position_custom_skills` | `...\Models\PositionCustomSkill` | `360_create_position_custom_skills_table.php` |
| `position_custom_tasks` | `...\Models\PositionCustomTask` | `370_create_position_custom_tasks_table.php` |

`PositionSchemaOwnership::MODELS` and `::LEGACY_MIGRATIONS` are the module's explicit ownership declarations, cross-checked against the Core audit inventory by tests. Candidate and Job Title schemas remain **shared** and are intentionally excluded.

## Compatibility behavior

- Four new module-owned model entry points extend the existing `App\Models\...` classes, as the Phase 5C.24 Position entry point does.
- The module's assignment import lookup queries its module-owned `PositionAssignment` model while keeping the legacy interface return type.
- The module owns a `PositionActivity` compatibility model, but the deletion service intentionally continues to create activity records using `App\Models\PositionActivity`. Eloquent lifecycle observers registered on the host class are **not** automatically invoked for a subclass. Keeping the host class at this write boundary preserves the `created` event contract and assignment safeguards until the listeners are explicitly migrated and tested.
- Inherited relationships still resolve host model types. Route model binding, existing code, factories, table names, casts, foreign keys, and historical records are unchanged.
- Installations without the Positions module continue using the host implementations.

## Migration ownership decision

**Migration execution ownership stays with the original `database/migrations` filenames for existing installations and fresh installations using the current monolith.** This is intentional: copying or renaming previously executed Laravel migration files into a module directory can produce duplicate table creates or divergent migration histories. No migration move is authorized by this phase.

Before changing migration loading, prove a **fresh Core+Positions install**, a **fresh Core-only install**, and an **upgrade of a populated existing install**, including migration repository entries, reversibility and module-disabled behavior. A Core-only install's required schema should be determined from dependency contracts rather than merely skipping the five migrations.

## Validation

1. `php artisan insite:positions:schema-audit` (read-only; expect no conflicts).
2. `php artisan test tests/Feature/Core/PositionsModuleSchemaModelOwnershipTest.php tests/Feature/Core/PositionsModuleSchemaOwnershipAuditTest.php tests/Feature/Core/PositionsModuleAssignmentImportLookupBoundaryTest.php`.
3. `php artisan test` and `npm run build`.
4. With module selected, test creating/editing Positions, deletion activity and host-model created-event listeners, assignment import lookup, and related custom skills/tasks; check legacy fallback where applicable.
5. Inspect `git status --short` before committing.

## Remaining work

These are **compatibility models**, not full independent implementations. Next milestone must validate enable/disable and deployment combinations, and record any necessary fixes before Positions is declared independently managed. No existing host model or migration should be deleted as part of this milestone.
