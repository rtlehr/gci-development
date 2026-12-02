<?php

namespace App\Core\Modules;

/** Resolves declared page metadata only. Route authorization remains mandatory. */
final class ModuleFrontend
{
    public function __construct(private readonly ModuleCatalog $catalog, private readonly ModuleDependencyResolver $resolver) {}

    /** @return array{component: string, layout: string, asset: string, api_version: int}|null */
    public function forUser(string $moduleId, string $page, bool $authenticated, array $permissions): ?array
    {
        if (! $authenticated || ! ModuleFrontendDefinitions::validPageName($page)
            || ! in_array($moduleId, $this->resolver->resolve(), true)) {
            return null;
        }
        $module = $this->catalog->find($moduleId);
        $frontend = $module['metadata']['frontend'] ?? null;
        $definition = $frontend->pages->{$page} ?? null;
        if ($definition === null) {
            return null;
        }
        $gate = $definition->layout === 'admin' ? 'view_admin' : 'access_portal';
        if (! in_array($gate, $permissions, true) || ! in_array($definition->permission, $permissions, true)) {
            return null;
        }

        return [
            'component' => 'Modules/'.$moduleId.'/'.$module['version'].'/'.$page,
            'layout' => $definition->layout,
            'asset' => $moduleId.'/'.$module['version'].'/'.$page.'.js',
            'api_version' => $frontend->api_version,
        ];
    }
}
