<?php

namespace App\Core\Modules;

use App\Services\CurrentUserContext;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serves only declared, authorized, independently compiled module pages. */
final class ModuleFrontendAssets
{
    public function __construct(
        private readonly ModuleCatalog $catalog,
        private readonly ModuleFrontend $frontend,
        private readonly CurrentUserContext $user,
    ) {}

    /** Module controllers use this instead of passing a virtual component name directly to Inertia. */
    public function render(string $module, string $page, array $props = []): Response
    {
        $descriptor = $this->authorized($module, $page);
        $version = $this->catalog->find($module)['version'];
        abort_unless($this->file($module, $version, $page, 'js') !== null, 404);
        $url = fn (string $extension) => route('insite.module-frontend.asset', [
            'module' => $module, 'version' => $version, 'page' => $page, 'extension' => $extension,
        ], false);

        return Inertia::render('Modules/Host', [
            'modulePage' => $descriptor + [
                'script' => $url('js'),
                'stylesheet' => $this->file($module, $version, $page, 'css') !== null ? $url('css') : null,
            ],
            'moduleProps' => (object) $props,
        ]);
    }

    public function asset(string $module, string $version, string $page, string $extension): BinaryFileResponse
    {
        $this->authorized($module, $page);
        $path = $this->file($module, $version, $page, $extension);
        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => $extension === 'js' ? 'text/javascript; charset=utf-8' : 'text/css; charset=utf-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }

    private function authorized(string $module, string $page): array
    {
        $descriptor = $this->frontend->forUser($module, $page, $this->user->user() !== null, $this->user->permissions());
        abort_if($descriptor === null, 404);

        return $descriptor;
    }

    private function file(string $module, string $version, string $page, string $extension): ?string
    {
        if (! ModuleFrontendDefinitions::validPageName($page) || ! in_array($extension, ['js', 'css'], true)) {
            return null;
        }
        $record = $this->catalog->find($module);
        if ($record === null || $record['version'] !== $version) {
            return null;
        }
        $root = realpath($record['path']);
        if ($root === false || is_link($record['path'])) {
            return null;
        }
        $path = $root;
        foreach (['frontend-dist', $version, $page.'.'.$extension] as $segment) {
            // Exact casing on Windows as well as Linux; no symlink traversal.
            $entries = is_dir($path) ? scandir($path) : false;
            if ($entries === false || ! in_array($segment, $entries, true)) {
                return null;
            }
            $path .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($path)) {
                return null;
            }
        }
        $real = realpath($path);
        if ($real === false || ! is_file($real) || ! str_starts_with($real, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }
}
