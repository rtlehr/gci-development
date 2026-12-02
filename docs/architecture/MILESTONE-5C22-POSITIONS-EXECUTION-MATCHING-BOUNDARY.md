# Phase 5C.22 — Positions execution-time matching boundary

## Starting point

Source: `newModular.zip`, following Phase 5C.21. Previous confirmed clean Git checkpoint was `40f3767` (Phase 5C.20); the source ZIP already includes Phase 5C.21 files. **Verify local Git status before applying.**

## Objective

Re-use `App\Contracts\Positions\PositionImportLookup` at **execution time** for Position and Candidate matching, in addition to its existing use in import validation. Avoid inadvertently creating duplicate records when a prior validation result becomes stale or an earlier spreadsheet row created the matching record.

## Implementation

- `ImportExecutionService` now injects `PositionImportLookup`, alongside `PositionAssignmentImportLookup` added in 5C.21.
- For Positions: re-check Position Code with the contract before insert; reject a conflicting saved match; require an explicit `update` or `use_existing` resolution when the match was discovered only during execution.
- For Candidates: re-check the Person/Position pair before insert; reject mismatched cached Candidate IDs; require explicit review when a match was discovered only during execution.
- Previously validated, resolved records continue through their existing update/use-existing paths. Execution journaling, rollback and import row transactions remain unchanged.
- The active module supplies the lookup via `ModulePositionImportLookup`; the Core-only fallback uses `LegacyPositionImportLookup`.

## Safety and scope

This is a *matching boundary*, not a full extraction of Position/Candidate persistence into modules. Model types in the contract remain transitional. No schema, migrations, Vue, routes, or permissions changed. Core import writing and auditing remain owned by Data Import.

## Verify

```powershell
php artisan test tests/Feature/Core/PositionsModuleExecutionMatchingBoundaryTest.php tests/Feature/Core/PositionsModuleImportLookupBoundaryTest.php tests/Feature/Core/PositionsModuleAssignmentImportLookupBoundaryTest.php tests/Feature/Admin/DataImportTest.php
php artisan test
npm run build
git status --short
```

Check both selected and fallback configurations. Using a test import, validate and execute a Position record, confirm it saves once, then check a Person/Position Candidate record and an Assignment. Re-importing an existing record should trigger the normal review/selection process rather than silently inserting another. **Do not commit until the full tests, build, and browser verification pass.**

## Next milestones

Continue the integration-contract audit, then assess Position model and migration ownership and full Core-only/module-enabled independence scenarios. Do not move shared People identity data into Positions.
