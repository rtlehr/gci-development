<?php

namespace App\Core\Modules;

use Illuminate\Support\Facades\Route;

/** Read-only, request-specific navigation. Visibility is not route authorization. */
final class ModuleNavigation
{
    public function __construct(private readonly ModuleCatalog $catalog, private readonly ModuleDependencyResolver $resolver) {}

    public function forUser(bool $authenticated, array $permissions): array
    {
        if (! $authenticated) {
            return [];
        }
        $enabled = $this->resolver->resolve();
        $result = [];
        foreach ($this->catalog->all() as $module) {
            if (! in_array($module['id'], $enabled, true)) {
                continue;
            }
            foreach ($module['metadata']['navigation'] ?? [] as $entry) {
                $gate = $entry->placement === 'admin' ? 'view_admin' : 'access_portal';
                if (! in_array($gate, $permissions, true) || ! in_array($entry->permission, $permissions, true)) {
                    continue;
                }
                $route = Route::getRoutes()->getByName($entry->route);
                // Navigation targets must be static, local GET routes in the module's reserved URL space.
                $prefix = $entry->placement.'/modules/'.$module['id'];
                if (! $route || ! in_array('GET', $route->methods(), true) || $route->getDomain() !== null
                    || str_contains($route->uri(), '{')
                    || ($route->uri() !== $prefix && ! str_starts_with($route->uri(), $prefix.'/'))) {
                    continue;
                }
                $href = '/'.$route->uri();
                if (! preg_match('~^/[a-zA-Z0-9_/-]+$~D', $href)) {
                    continue;
                }
                $result[] = [
                    'id' => $entry->id, 'label' => $entry->label, 'href' => $href,
                    'placement' => $entry->placement, 'icon' => $entry->icon ?? 'Package',
                    'order' => $entry->order ?? 100,
                ];
            }
        }
        usort($result, fn (array $a, array $b) => [$a['order'], $a['id']] <=> [$b['order'], $b['id']]);
        return $result;
    }
}
