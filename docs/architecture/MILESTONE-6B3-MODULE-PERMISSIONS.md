# Phase 6B.3 — Module permission registration

Version 2 manifests may declare permissions as a list of objects containing `id`, `label`, and optional `description`. IDs must start with the exact module identifier followed by a dot and a lowercase action (additional dot-separated action segments allowed). Example:

```json
{"permissions":[{"id":"hello-world.view","label":"View Hello World","description":"Access the module page."}]}
```

Labels are limited to 255 UTF-8 bytes and descriptions to 4000 bytes. Duplicate IDs, unknown fields, foreign namespaces and grant declarations are rejected during manifest parsing. V1 modules retain their existing behavior. The module ID is immutable; the group is derived as `Module: <id>`.

## Lifecycle

After the Core migration has run, preview trusted local module permissions using `php artisan insite:modules:permissions <id>`. Apply with `--apply` and interactive confirmation (production requires `--force` after review). The command is a deployment operation, not an upload validator or web endpoint. No writes occur at application boot. The future controlled installer will invoke the same registry after package trust and compatibility checks and before activation.

The registry plans all declarations before writing, rechecks ownership inside a transaction, and relies on the existing unique name index for concurrent insertion protection. Existing unowned or differently owned names are conflicts, including case-insensitive matches. It never adopts an existing permission. The `permissions.module_owner` field is nullable for Core/custom permissions and not mass assignable; module permissions are locked against generic editing/deletion. Existing role and direct-user pivots are preserved. Only metadata belonging to the same module can be updated. Removed declarations are retained; retirement and upgrade policy are deferred. The migration refuses rollback while managed permissions exist.

No role or user assignments are written by registration. Existing Core Owner role seeding intentionally grants all permissions if explicitly rerun; that behavior is unchanged. Existing assignment screens operate on the shared permissions table. A module must also enforce its permissions on server routes; registration is not route authorization. Deactivation remains controlled by the existing activation mechanism and does not delete permission rows or assignments. Cached authorization and deployment route cache behavior remain governed by existing Core services.

Package signature validation, deployment-wide locking, full installer preflight and upgrade/uninstallation remain future milestones. Only reviewed local code belongs under the trusted modules directory. Do not place untrusted ZIP contents there.

## Idempotency correction

The registry applies boolean casts locally when comparing existing permission metadata, so integer or string representations of boolean database columns do not cause unnecessary updates. Real changes to either flag still trigger an update. The shared Permission model and existing UI serialization are unchanged.
