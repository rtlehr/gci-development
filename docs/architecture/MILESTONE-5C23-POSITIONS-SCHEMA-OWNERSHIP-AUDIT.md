# Phase 5C.23 — Positions Model and Schema Ownership Safety Audit

**Base Git checkpoint:** `bbfcf4f` (`architecture/modular-foundation`). **Reported tests before this milestone:** 394 passed (2,414 assertions). This release changes **no models, migrations, tables, existing data, routes or UI**.

## Decision

Do **not** move or duplicate migration files that have already run in Core. Laravel records applied migration basenames in its `migrations` table. Moving or recreating them in `modules/positions/database/migrations/` prematurely risks a double-create or divergent fresh-install vs upgrade paths. Existing consumers also reference `App\Models\Position`, `PositionAssignment`, `PositionActivity`, `PositionCustomSkill`, `PositionCustomTask` and `Candidate`. Moving PHP models without compatibility design could break factories, Eloquent relationships, controllers and import/export paths.

This milestone adds a read-only audit command and guard tests to establish the precise baseline before any ownership transition. The command **does not inspect or modify the live database**. It verifies the original migration files are present, enumerates any module-local migrations, and detects simple duplicate `Schema::create()` declarations or reused migration filenames. This is a guard, not an exhaustive PHP parser or a replacement for migration-history checks.

## Schema boundaries

| Table | Legacy Core migration | Proposed domain |
|---|---|---|
| `positions` | `280_create_positions_table.php` | Positions aggregate |
| `position_assignments` | `290_create_position_assignments_table.php` | Positions aggregate; People linked through interfaces |
| `position_activities` | `330_create_position_activities_table.php` | Positions aggregate |
| `position_custom_skills` | `360_create_position_custom_skills_table.php` | Positions aggregate |
| `position_custom_tasks` | `370_create_position_custom_tasks_table.php` | Positions aggregate |
| `candidates` | `300_create_candidates_table.php` | Shared recruitment workflow; ownership unresolved |
| `candidate_step_events` | `310_create_candidate_step_events_table.php` | Shared recruitment workflow; ownership unresolved |
| `job_title_skills` | `340_create_job_title_skills_table.php` | Shared Job Title catalog |
| `job_title_tasks` | `350_create_job_title_tasks_table.php` | Shared Job Title catalog |

Core `people`, `organizations`, `users`, `job_titles`, and `workflows` remain shared Core domain entities. This inventory is *not* a decision to relocate shared tables under Positions.

## Apply and verify

Extract the changed-files-only ZIP at `C:\Development\Vue\IRAD`. Run:

```powershell
php artisan insite:positions:schema-audit
php artisan test tests/Feature/Core/PositionsModuleSchemaOwnershipAuditTest.php
php artisan test
npm run build
git status --short
```

The new regression file contains **5 tests**, so the expected total is **399** if no other tests changed. The audit must report no conflicts. Do not run any `migrate`, `migrate:fresh`, `migrate:rollback` or modify production tables for this milestone.

## Later migration/model transition prerequisites

1. Enumerate all model references, relationships, factories, migrations, reporting and Data Import/export callers; decide stable cross-domain interfaces.
2. Review real `migrations` history in each installation and document clean-install, upgraded-install, selected-module, legacy-module and Core-only scenarios.
3. Design a compatibility approach for `App\Models` names: preserve alias/facade or use an explicit incremental rebind. Avoid two Eloquent model classes accidentally representing incompatible definitions.
4. Keep original historical migrations or adopt a verified baseline/transition strategy; create **new additive module migrations** only with unique filenames and clear install sequencing.
5. Prove the deployment matrix using disposable databases, full Pest tests and manually checked role/route parity before changing the existing schema ownership.

**Exit criterion for 5C.23:** Audit and regression guards pass, and ownership questions are documented. Actual migration/model relocation is **deferred** until its compatibility path has been designed and tested.
