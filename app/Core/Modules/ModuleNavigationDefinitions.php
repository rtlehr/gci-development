<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use stdClass;

/** Declarative navigation; never loads module code. */
final class ModuleNavigationDefinitions
{
    public const ICONS = ['Package', 'Settings', 'Users', 'BriefcaseBusiness', 'FileText', 'LayoutDashboard', 'BarChart3', 'ClipboardList'];

    public static function validate(string $module, array $entries, array $permissions): array
    {
        $seen = [];
        $routes = [];
        $allowed = array_map(fn (stdClass $entry) => $entry->id, $permissions);
        foreach ($entries as $entry) {
            $fields = (array) $entry;
            $id = $fields['id'] ?? null;
            $route = $fields['route'] ?? null;
            $pattern = '/^'.preg_quote($module, '/').'\.[a-z][a-z0-9_-]*(?:\.[a-z][a-z0-9_-]*)*$/D';
            if (array_diff(array_keys($fields), ['id', 'label', 'route', 'placement', 'permission', 'icon', 'order']) !== []
                || ! is_string($id) || strlen($id) > 255 || ! preg_match($pattern, $id)
                || ! is_string($route) || strlen($route) > 255 || ! preg_match($pattern, $route)
                || ! is_string($fields['label'] ?? null) || trim($fields['label']) === '' || strlen($fields['label']) > 120
                || ! in_array($fields['placement'] ?? null, ['portal', 'admin'], true)
                || ! in_array($fields['permission'] ?? null, $allowed, true)
                || ! in_array($fields['icon'] ?? 'Package', self::ICONS, true)
                || ! is_int($fields['order'] ?? 100) || ($fields['order'] ?? 100) < 0 || ($fields['order'] ?? 100) > 10000) {
                throw new InvalidArgumentException("Invalid navigation declaration on module [{$module}].");
            }
            $destination = $fields['placement'].'|'.$route;
            if (isset($seen[$id]) || isset($routes[$destination])) {
                throw new InvalidArgumentException("Duplicate module navigation [{$id}].");
            }
            $seen[$id] = $routes[$destination] = true;
        }
        return $entries;
    }
}
