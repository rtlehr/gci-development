<?php

namespace App\Core\Modules;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Discovers module metadata without loading or executing module code.
 * Manifest validation is shared with the future package staging workflow.
 */
final class ModuleCatalog
{
    public function __construct(private readonly string $directory) {}

    /** @return list<array{id: string, name: string, version: string, path: string, requires: array<string, string>, provider: ?string, core: ?string, manifest_version: int, metadata: array}> */
    public function all(): array
    {
        if (! File::isDirectory($this->directory)) {
            return [];
        }

        $modules = [];

        foreach (File::directories($this->directory) as $directory) {
            $manifest = $directory.DIRECTORY_SEPARATOR.'module.json';

            if (! File::isFile($manifest)) {
                continue;
            }

            $data = ModuleManifest::parse(File::get($manifest), $manifest);

            if (basename($directory) !== $data['id']) {
                throw new InvalidArgumentException("Module [{$data['id']}] must reside in a directory with the same name.");
            }

            if (isset($modules[$data['id']])) {
                throw new InvalidArgumentException("Duplicate module identifier [{$data['id']}].");
            }

            $modules[$data['id']] = $data + ['path' => $directory];
        }

        ksort($modules);

        return array_values($modules);
    }

    /** @return array{id: string, name: string, version: string, path: string, requires: array<string, string>, provider: ?string, core: ?string, manifest_version: int, metadata: array}|null */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $module) {
            if ($module['id'] === $id) {
                return $module;
            }
        }

        return null;
    }
}
