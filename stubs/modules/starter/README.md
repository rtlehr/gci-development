# Insite Module Starter Kit (Phase 6C.1)

This inert template lives outside `modules/`. Every `.stub` file is rendered and its suffix removed by the future generator. Do not copy raw stubs into the module catalog.

## Replacement contract

| Token | Value |
| --- | --- |
| `{{MODULE_ID}}` | canonical lowercase kebab-case, letters/digits, no empty segments; first character a letter |
| `{{MODULE_CLASS}}` | valid PascalCase PHP namespace segment and provider prefix |
| `{{MODULE_TABLE}}` | unique module-owned SQL identifier, max 64 ASCII characters, includes module identity |
| `{{MIGRATION_TIMESTAMP}}` | Laravel migration timestamp `YYYY_MM_DD_HHMMSS` |
| `{{MODULE_NAME_JSON}}` | complete JSON-encoded display name including quotes |
| `{{MODULE_ADMIN_LABEL_JSON}}` | complete JSON-encoded display name plus Settings suffix, max 120 bytes |
| `{{MODULE_PUBLISHER_JSON}}` | complete JSON-encoded publisher including quotes |

Render tokens in relative paths and file bodies in one nonrecursive substitution pass. Preserve Vue interpolation. Validate IDs, reserved filesystem names, namespace/table collisions, field lengths and destination containment before writing; reject existing destinations. Validate rendered manifest with Core's ModuleManifest. Do not interpolate display names into PHP or Vue source. Use `php artisan insite:modules:make hello-world --name="Hello World" --dry-run` to preview or omit `--dry-run` to generate. See `docs/architecture/MILESTONE-6C2-MODULE-GENERATOR.md`.

Database table declarations are descriptive pending Phase 6G.3 conflict checks. The example migration must be explicitly reviewed. No runtime code or installed module is added by this milestone.
