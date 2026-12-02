# Phase 6B.5 — Module settings and configuration

## Contract

Version 2 manifests may declare a `settings` object keyed by lower-case identifiers (letters, digits and underscores; maximum 64 characters). Each setting requires `type`, `label` and `permission` (a permission declared by the same module). Optional fields: `description`, `required`, `sensitive`, `default`. Types are `string` (optional `max_length`, measured in bytes), `integer` (optional inclusive `min` and `max`), `boolean`, and `select` (required list of distinct string `options`). Values use strict JSON types, not implicit form-string coercion. Unknown fields are rejected. There are at most 100 settings per module. Module IDs declaring settings are limited to 100 characters.

```json
{
  "permissions": [{"id":"hello-world.manage","label":"Manage Hello World"}],
  "settings": {
    "welcome_message": {"type":"string","label":"Welcome message","permission":"hello-world.manage","default":"Hello World!","required":true,"max_length":255},
    "show_version": {"type":"boolean","label":"Show version","permission":"hello-world.manage","default":true},
    "style": {"type":"select","label":"Style","permission":"hello-world.manage","options":["standard","compact"],"default":"standard"}
  }
}
```

Legacy manifests are unchanged. The catalog validates metadata without executing providers. Sensitive settings cannot include non-null defaults in package metadata. Required settings may be initially unset; installation must check `missingRequired()` before activation. Optional null overrides are distinct from resetting to the manifest default.

## Storage and services

The additive Core migration creates `module_settings` with a composite primary key (`module_id`, `setting_key`). All overrides are encrypted JSON using Laravel Crypt and the installation APP_KEY. Keep the key and its backups secure; use the existing previous-key mechanism for rotation. Do not regenerate APP_KEY to fix testing or deployment problems. No global site settings or legacy tables are modified. No writes happen at startup. Rollback refuses to drop a populated settings table. Deactivation does not erase settings.

`ModuleSettings` resolves definitions through the existing catalog. `get(module, key)` is a trusted server-side runtime accessor, not an authorized HTTP endpoint. `forAdministration(module)` requires an authenticated current user with `view_admin` and filters fields by each declared permission; sensitive values are always redacted, with only an override-presence flag. `update(module, values)` validates and authorizes the entire patch before a transactional upsert. `reset(module, key)` checks the same permissions and refuses to remove required settings without defaults. `missingRequired(module)` is a trusted server-side readiness check. Stored values are revalidated when read; stale incompatible values fail closed. No new permissions are granted.

## Boundaries and follow-up

The generic HTTP settings form, installer-authorized initial configuration, display-name/navigation overrides, audit integration, required-setting activation enforcement and installation locks belong to subsequent milestones. The future HTTP layer must validate form types, avoid flashing or logging secrets, and use permission-checked administrative methods. Trusted PHP code is not sandboxed; do not expose runtime getters or raw decrypted data to Inertia. No automatic cleanup of removed manifest keys or upgrades is implemented. No settings UI or routes are introduced here.

## Verification

Run `php artisan migrate`, `php artisan test tests/Unit/Core/ModuleManifestTest.php`, `php artisan test tests/Feature/Core/ModuleSettingsTest.php`, and `php artisan test`. No frontend rebuild is required.
