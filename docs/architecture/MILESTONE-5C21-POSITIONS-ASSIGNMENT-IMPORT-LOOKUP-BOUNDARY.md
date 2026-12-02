# Milestone 5C.21 — Position Assignment Import Lookup Boundary

## Baseline

- Branch: `architecture/modular-foundation`
- Starting Git commit: `40f3767`
- Starting test suite: 385 passing tests (2,386 assertions)

## Scope

Extract the **existing-assignment lookup** used by `ImportExecutionService` into a contract owned by the host (`App\Contracts\Positions\PositionAssignmentImportLookup`).

- `ModulePositionAssignmentImportLookup` is selected when Positions is activated.
- `LegacyPositionAssignmentImportLookup` remains the fallback when legacy Positions is allowed but the module is not selected.
- The importer uses constructor injection and no longer assembles the Position Assignment lookup query.
- Both implementations preserve the prior search: match `person_id` and `position_id`, select the record with the highest `id`.
- Core-only configurations with legacy Positions disabled do not register the lookup.

## Explicitly unchanged

`ImportExecutionService` still owns import transactions, column filtering, update/create behavior, required start-date validation, journal entries, counters and rollback handling. The contract is **not** yet a write interface. No changes to database schema, model namespaces, authorization, routes, or UI.

## Follow-on work

- Assess whether Position/Candidate and Position Assignment writes during import should move behind a higher-level command contract; preserve journaling and transaction semantics.
- Audit other direct Position Assignment usages in Core and Data Import rollback.
- Resolve Position model and migration ownership only after integration boundaries are verified.

## Verification

1. `php artisan test tests/Feature/Core/PositionsModuleAssignmentImportLookupBoundaryTest.php tests/Feature/Core/PositionsModuleImportLookupBoundaryTest.php tests/Feature/Admin/DataImportTest.php`
2. `php artisan test` — expected **389** passing if the baseline was 385.
3. `npm run build`
4. Verify Data Import updates the latest existing assignment instead of creating another and still requires a Start Date for new assignments.
5. `git status --short` and check **eight** new/modified files before commit.

No tests were run in the packaging environment because Composer dependencies and a configured test database are not provided in the source archive.
