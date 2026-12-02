# Phase 6A — Module Starter Kit and installation framework

Approved 2026-12-02. Baseline reported by developer: 02362f3, 421 passing tests, Phase 5C.27.

Extend the existing catalog, resolver, activator, preflight and migration planner; preserve Demo and transitional Positions. New modules use Core contracts, not Positions internals. Separate the generator/template (outside modules), reference Hello World module and generic installer. Keep immutable technical IDs and configurable display names/settings. Independent customer deployments retain deployment-level policy.

## Milestones

- 6B.1 manifest; 6B.2 autoload; 6B.3 permissions; 6B.4 navigation; 6B.5 settings; 6B.6 frontend proof of concept.
- 6C.1 template; 6C.2 generator; 6D Hello World.
- 6E.1 packaging; 6E.2 signatures and trusted publishers.
- 6F.1 registry; 6F.2 isolated uploads; 6G.1 archive/integrity validation; 6G.2 compatibility; 6G.3 conflicts.
- 6H.1 administration; 6H.2 upload/validation wizard; 6H.3 configuration/review.
- 6I.1 inactive migration planning; 6I.2 restricted deployment; 6I.3 locking/recovery; 6J activation/deactivation/audit.
- 6K end-to-end ZIP install; 6L second independent module; 6M documentation and full regression.

## Boundaries

Validate metadata without executing PHP; verify signatures against independently provisioned trust; reject unsafe archive paths, links, excessive expansion and conflicting resources. Browser uploads must not directly publish executable code. Production deployment uses restricted privileges and explicit approval. No automatic Composer installation. Migrations require review and may not be transactionally reversible on MySQL/MariaDB. Failed installations remain inactive with recorded recovery state. Deactivation preserves data. Destructive uninstall and automatic upgrades deferred. Independently compiled frontend assets are preferred subject to proof of concept; controlled deployment builds are the fallback. Optional AI is not a module prerequisite.

Acceptance: install signed Hello World and a separately generated second module without manual Core edits, enforce permissions and inactive routes, preserve existing modules, test failure recovery and Windows/Linux compatibility, and pass full regression.
