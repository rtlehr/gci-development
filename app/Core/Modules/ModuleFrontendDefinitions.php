<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use stdClass;

/** Metadata only: no asset loading or execution. */
final class ModuleFrontendDefinitions
{
    public static function validate(string $module, stdClass $frontend, array $permissions): void
    {
        $fields = (array) $frontend;
        if (array_diff(array_keys($fields), ['api_version', 'pages']) !== []
            || ($fields['api_version'] ?? null) !== 1
            || ! (($fields['pages'] ?? null) instanceof stdClass)) {
            throw new InvalidArgumentException("Invalid frontend contract on module [{$module}].");
        }

        $allowed = array_map(fn (stdClass $entry) => $entry->id, $permissions);
        $seen = [];
        foreach ((array) $fields['pages'] as $page => $definition) {
            if (! self::validPageName($page) || ! $definition instanceof stdClass) {
                throw new InvalidArgumentException("Invalid frontend page on module [{$module}].");
            }
            $key = strtolower($page);
            if (isset($seen[$key])) {
                throw new InvalidArgumentException("Duplicate frontend page [{$page}] on module [{$module}].");
            }
            $seen[$key] = true;
            $entry = (array) $definition;
            if (array_diff(array_keys($entry), ['layout', 'permission']) !== []
                || ! in_array($entry['layout'] ?? null, ['portal', 'admin'], true)
                || ! in_array($entry['permission'] ?? null, $allowed, true)) {
                throw new InvalidArgumentException("Invalid frontend page declaration [{$page}] on module [{$module}].");
            }
        }
    }

    public static function validPageName(mixed $page): bool
    {
        return is_string($page) && strlen($page) <= 80
            && preg_match('/^[A-Z][A-Za-z0-9]*$/D', $page) === 1
            && preg_match('/^(?:CON|PRN|AUX|NUL|COM[0-9]|LPT[0-9])$/iD', $page) !== 1;
    }
}
