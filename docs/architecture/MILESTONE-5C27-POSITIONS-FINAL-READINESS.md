# Phase 5C.27 — Positions extraction closeout and conditional readiness

Baseline: `af26185` (5C.26 committed); full suite last reported **415 passing, 2,538 assertions**.

## Decision: conditional closeout, not independent standalone deployment

The Positions extraction can serve as a **transitional modular-monolith reference** for Financial development. It is **not** approved as a Core-free or legacy-disabled standalone module. This milestone adds a read-only readiness command and tests; it does not change behavior, activation, tables, or migrations.

## Supported configurations

| Selected Positions | Legacy switch | Readiness | Interpretation |
| --- | --- | --- | --- |
| Yes | On | Supported with conditions | Module controllers/services behind Core contracts; legacy models/schema remain |
| No | On | Supported with conditions | Legacy host fallback |
| Yes | Off | Blocked | Module provider and routes still short-circuit |
| No | Off | Blocked pending separate verification | Core-only deployment needs an independent acceptance test |

`INSITE_LEGACY_POSITIONS_ENABLED` must **not** be flipped off in current production deployments on the strength of this audit. Selected modules and permissions remain different concepts. Audit results cannot establish that users have permission to access a route.

## Ownership: what is done, what is transitional

- Module-owned route handlers, most business services, dashboard implementation and import lookup boundaries are exercised through Core-owned interfaces.
- Five Positions-owned tables are declared in `Insite\Modules\Positions\Support\PositionSchemaOwnership`; existing migration files stay in `database/migrations` to preserve Laravel migration history.
- Module `Position`, `PositionAssignment`, `PositionActivity`, `PositionCustomSkill`, and `PositionCustomTask` are compatibility subclasses of `App\Models` classes. They are not independent model replacements.
- Deletion activity intentionally uses the host `PositionActivity` class for existing Eloquent event listeners. A separate event migration/reconciliation test is required before changing this.
- People, Candidates and Job Titles are cross-domain/shared entities. Do not move these without a separate boundary decision.

## Commands

```powershell
php artisan insite:positions:schema-audit
php artisan insite:positions:readiness
php artisan test tests/Feature/Core/PositionsModuleReadinessAuditTest.php
php artisan test
npm run build
git status --short
```

The readiness command is read-only, based on the current config and source files. It prints **SUPPORTED WITH CONDITIONS** or **BLOCKED** and exits non-zero for blocked modes. It is **not** a production approval and does not replace end-to-end or upgrade testing.

## Manual acceptance before declaring the extraction finished

- [ ] Record schema-audit and readiness output for the intended deployment configuration.
- [ ] Focused tests and full regression suite pass; frontend build passes.
- [ ] In separate development installations, test selected/on and unselected/on configurations; verify module route guards and existing permissions.
- [ ] Verify Position create/edit/delete safeguards; assignment history; Candidate and custom skill/task flows; PM/PMO dashboards; Data Import record matching and updates.
- [ ] Verify migration history against an **existing database copy**, and clean installs using the same original filenames; confirm data preservation.
- [ ] Review and accept the compatibility-model inheritance and PositionActivity event limitation, or create follow-up work.
- [ ] Commit this milestone and confirm a clean branch.

## Financial module entry criteria

Financial can begin using the existing catalog, activation, permission, contract and testing patterns **without** inheriting Positions' `legacy_positions_enabled` switch, model subclassing, or Core migration ownership. Build Financial with its own domain model, migrations, provider, route guards and contracts from the outset. This is a separate module with no assumed dependency on Positions.

## Remaining technical debt (explicitly not signed off as standalone)

1. Remove the legacy flag dependency in Positions provider/routes after supported mode tests.
2. Replace legacy-model subclassing only after relationship and downstream consumer audits.
3. Plan migration relocation only if necessary, protecting migration history in upgrades and fresh installs.
4. Migrate Eloquent activity event listeners and test event delivery before changing the write model.
5. Verify Core-only deployments as a distinct supported product option before enabling them.

**Closeout decision:** conditional handoff to Financial architecture, subject to the above manual verification and an explicit acceptance of transitional constraints. Full standalone module independence has **not** been established.
