<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use stdClass;

/** Declarative, module-owned permissions; no database access or executable code. */
final class ModulePermissionDefinitions
{
    public static function validate(string $module, array $entries): array
    {
        $seen = [];
        foreach ($entries as $entry) {
            if (! $entry instanceof stdClass) {
                throw new InvalidArgumentException('Permission entries must be objects.');
            }
            $fields = (array) $entry;
            $id = $fields['id'] ?? null;
            if (array_diff(array_keys($fields), ['id', 'label', 'description']) !== []
                || ! is_string($id) || strlen($id) > 255
                || ! preg_match('/^'.preg_quote($module, '/').'\.[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)*$/D', $id)) {
                throw new InvalidArgumentException("Invalid permission ownership or fields on module [{$module}].");
            }
            if (isset($seen[$id])) {
                throw new InvalidArgumentException("Duplicate module permission [{$id}].");
            }
            if (! isset($fields['label']) || ! is_string($fields['label']) || trim($fields['label']) === '' || strlen($fields['label']) > 255
                || (array_key_exists('description', $fields) && (! is_string($fields['description']) || strlen($fields['description']) > 4000))) {
                throw new InvalidArgumentException("Invalid permission label or description [{$id}].");
            }
            $seen[$id] = true;
        }

        return $entries;
    }
}
