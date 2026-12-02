# Phase 5C.26 — Positions Module Independence Verification

## Purpose and baseline

Verify the supported Positions module/legacy compatibility configurations after Phase 5C.25 (Git baseline `1aa189a`). This is a **verification gate**, not a migration or a declaration of complete standalone independence.

## Automated acceptance matrix

| Area | Legacy (module unselected) | Module selected with legacy integration enabled | Notes |
| --- | --- | --- | --- |
| Position writes contract | Core `PositionService` | Module `ModulePositionService` | The two remain compatible |
| Position import matching | Legacy lookup | Module lookup | Position and Candidate matching |
| Assignment import lookup | Legacy lookup | Module lookup | Execution still owns writing/journaling |
| People ↔ Positions relationships | Legacy relationships | Module relationships | People remains shared Core |
| Workforce dashboard | Legacy dashboard | Module dashboard | Must preserve permissions/metrics |
| Portal route ownership | Host routes | Module controllers, guarded | Module routes must fail closed after deselection |
| Models | Existing host namespace | Compatibility subclasses | Not yet Core-independent |
| Schema | Original Core migrations | Same existing migration history | No migration relocation in this phase |

The new feature suite consolidates these checks into a single runnable gate. Prior tests provide deeper coverage for permissions, dashboards, data import, candidate handling, deletion events, and workflows.

## Unresolved independence conditions (must not be silently signed off)

1. **Legacy-integration switch:** `PositionsServiceProvider::register()` short-circuits when `insite_modules.legacy_positions_enabled` is false, even with Positions selected. This is a transitional dependency; module-selected/legacy-off is **not** a supported standalone mode.
2. **Model namespace:** module-owned Position, Assignment, Activity, Skill, and Task models still extend `App\Models` classes. Existing relationships and some writes deliberately use host models (including event-sensitive PositionActivity creation).
3. **Migration ownership:** five Positions tables are declared as module-owned but their original Core migration files remain in `database/migrations`; do **not** relocate/recreate them without a separately tested fresh-install and upgrade migration plan.
4. **Domain boundaries:** People, Candidates and Job Titles remain shared or cross-module entities; ensure consumers use contracts and do not assume Positions is installed.
5. **Core-only deployment:** a truly Core-only installation without legacy Positions needs a dedicated test/deployment scenario and any required additional guards. This milestone does not assert that unsupported combinations are ready for production.

## Manual verification checklist

In **development/test only**, with no destructive database resets:

- [ ] Confirm `php artisan insite:positions:schema-audit` reports no conflict.
- [ ] Run focused test below and full `php artisan test` suite.
- [ ] Run `npm run build` and inspect `git status --short`.
- [ ] With Positions enabled and legacy integration on, verify Position create/edit/delete safeguards, custom skills/tasks, Candidates tab, and assignment history.
- [ ] Verify PM and PMO dashboards, and that unauthorized users cannot access restricted Positions actions.
- [ ] Verify Data Import matches existing Positions and updates assignments without creating duplicate Person/Position assignments.
- [ ] With Positions unselected and legacy integration on **in a separate installation/configuration**, verify supported host fallback workflows still function.
- [ ] Verify existing records and Laravel migration history remain intact.
- [ ] Record any failures or unsupported feature-flag combinations before Phase 5C.27 sign-off.

## Commands

```powershell
php artisan insite:positions:schema-audit
php artisan test tests/Feature/Core/PositionsModuleIndependenceVerificationTest.php
php artisan test
npm run build
git status --short
```

## Exit criteria

The gate is complete when tests and manual workflows pass **for supported deployment configurations**, migration audit is clean, and remaining Core/legacy dependencies are explicitly accepted or tracked. Do not describe the module as fully independent until the above outstanding conditions have been resolved or product ownership expressly accepts them as transitional constraints. Financial may use the modular foundation without inheriting Positions' legacy dependencies.
