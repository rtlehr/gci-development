<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/** Developer-only scaffolding. Does not execute generated code or mutate the database. */
final class ModuleGenerator
{
    public function __construct(
        private readonly string $modulesDirectory,
        private readonly string $templateDirectory,
        private readonly ModuleCatalog $catalog,
    ) {}

    /** Render in memory; no filesystem writes, even for a preview. */
    public function plan(string $id, string $name, string $publisher = 'Insite'): array
    {
        if (! preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $id)
            || strlen($id) > 49 || preg_match('/^(con|prn|aux|nul|com[0-9]|lpt[0-9])$/iD', $id)) {
            throw new InvalidArgumentException('Invalid module identifier. Use lowercase kebab-case, up to 49 characters, excluding reserved filenames.');
        }
        if (in_array($id, ['demo', 'positions', 'frontend-proof'], true)) {
            throw new InvalidArgumentException("Reserved module identifier [{$id}].");
        }
        $name = trim($name);
        $publisher = trim($publisher);
        if ($name === '' || strlen($name.' Settings') > 120 || $publisher === '' || strlen($publisher) > 120
            || preg_match('/[\x00-\x1f\x7f]/', $name.$publisher)) {
            throw new InvalidArgumentException('Invalid display name or publisher. Display names may contain up to 111 bytes; publishers up to 120 bytes.');
        }
        $class = implode('', array_map(ucfirst(...), explode('-', $id)));
        // A namespace segment may not be a reserved PHP token (e.g. Class, Match).
        try {
            token_get_all('<?php namespace Insite\\Modules\\'.$class.'; class '.$class.'ServiceProvider {}', TOKEN_PARSE);
        } catch (\ParseError $exception) {
            throw new InvalidArgumentException('Invalid PHP namespace for this module identifier.', 0, $exception);
        }
        $table = 'insite_'.str_replace('-', '_', $id).'_records';
        $root = $this->root();
        $destination = $root.DIRECTORY_SEPARATOR.$id;
        $this->assertAvailable($root, $id);
        $tokens = [
            '{{MODULE_ID}}' => $id,
            '{{MODULE_CLASS}}' => $class,
            '{{MODULE_TABLE}}' => $table,
            '{{MIGRATION_TIMESTAMP}}' => gmdate('Y_m_d_His'),
            '{{MODULE_NAME_JSON}}' => json_encode($name, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            '{{MODULE_ADMIN_LABEL_JSON}}' => json_encode($name.' Settings', JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            '{{MODULE_PUBLISHER_JSON}}' => json_encode($publisher, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
        $files = $this->render($tokens);
        if (! isset($files['module.json'])) {
            throw new RuntimeException('Starter template has no module manifest.');
        }
        $manifest = ModuleManifest::parse($files['module.json']);
        $providerPath = $class.'ServiceProvider.php';
        if ($manifest['id'] !== $id || $manifest['metadata']['namespace'] !== 'Insite\\Modules\\'.$class
            || $manifest['provider'] !== 'Insite\\Modules\\'.$class.'\\'.$class.'ServiceProvider'
            || ! isset($files[$providerPath])) {
            throw new RuntimeException('Generated manifest does not match the requested ownership.');
        }
        foreach (['routes/web.php', 'README.md', 'Models/ExampleRecord.php',
            'Services/WelcomeService.php', 'Http/Controllers/ModuleController.php',
            'Http/Requests/UpdateSettingsRequest.php', 'tests/Unit/ManifestTest.php',
            'tests/Feature/RouteProtectionTest.php',
            'database/migrations/'.$tokens['{{MIGRATION_TIMESTAMP}}'].'_create_'.$table.'_table.php'] as $required) {
            if (! isset($files[$required])) {
                throw new RuntimeException('Missing required starter file ['.$required.'].');
            }
        }
        foreach (array_keys((array) $manifest['metadata']['frontend']->pages) as $page) {
            if (! isset($files['resources/js/pages/'.$page.'.vue'])) {
                throw new RuntimeException('Missing declared starter frontend page ['.$page.'].');
            }
        }
        $this->assertConflicts($manifest, $table);

        return ['id' => $id, 'name' => $name, 'namespace' => $manifest['metadata']['namespace'],
            'table' => $table, 'destination' => $destination, 'files' => $files, 'manifest' => $manifest];
    }

    public function generate(string $id, string $name, string $publisher = 'Insite'): array
    {
        $root = $this->root();
        // Serialize cooperating generators. Keep the lock file to avoid inode races.
        $lockPath = $root.DIRECTORY_SEPARATOR.'.module-generator.lock';
        if (is_link($lockPath)) {
            throw new RuntimeException('Unsafe generator lock path.');
        }
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('Unable to open module generation lock.');
        }
        $stage = null;
        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Another module generation is in progress.');
            }
            $plan = $this->plan($id, $name, $publisher);
            // Stage outside the catalog, on the same filesystem where possible.
            $stage = dirname($root).DIRECTORY_SEPARATOR.'.insite-module-stage-'.bin2hex(random_bytes(12));
            if (! mkdir($stage, 0700)) {
                $stage = null;
                throw new RuntimeException('Unable to create module staging directory.');
            }
            foreach ($plan['files'] as $relative => $contents) {
                $path = $stage.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $directory = dirname($path);
                if (! is_dir($directory) && ! mkdir($directory, 0755, true)) {
                    throw new RuntimeException('Unable to create generated directory.');
                }
                if (file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
                    throw new RuntimeException('Unable to write generated file.');
                }
            }
            $module = $plan['manifest'] + ['path' => $stage];
            $roots = ModuleNamespaceLoader::plan([...$this->catalog->all(), $module]);
            ModuleNamespaceLoader::assertProvider($module['provider'], $roots);
            $this->assertAvailable($root, $id);
            // Reserve the destination exclusively (rename alone can replace an empty directory on Unix).
            if (! @mkdir($plan['destination'], 0755)) {
                throw new RuntimeException('Module destination already exists or cannot be reserved.');
            }
            $published = false;
            try {
                // Publish the manifest last so a partially copied module is not discoverable.
                foreach (array_keys($plan['files']) as $relative) {
                    if ($relative === 'module.json') {
                        continue;
                    }
                    $from = $stage.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    $to = $plan['destination'].DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                    if (! is_dir(dirname($to)) && ! mkdir(dirname($to), 0755, true)) {
                        throw new RuntimeException('Unable to create module directory.');
                    }
                    if (! rename($from, $to)) {
                        throw new RuntimeException('Unable to publish module file.');
                    }
                }
                if (! rename($stage.DIRECTORY_SEPARATOR.'module.json', $plan['destination'].DIRECTORY_SEPARATOR.'module.json')) {
                    throw new RuntimeException('Unable to publish module manifest.');
                }
                $published = true;
            } finally {
                if (! $published) {
                    $this->removeTree($plan['destination']);
                }
            }
            return $plan;
        } finally {
            if ($stage !== null) {
                $this->removeTree($stage);
            }
            fclose($lock);
        }
    }

    private function root(): string
    {
        $root = realpath($this->modulesDirectory);
        if ($root === false || ! is_dir($root) || is_link($this->modulesDirectory)) {
            throw new RuntimeException('Invalid modules directory.');
        }
        return $root;
    }

    private function assertAvailable(string $root, string $id): void
    {
        foreach (scandir($root) ?: [] as $entry) {
            if (strcasecmp($entry, $id) === 0) {
                throw new InvalidArgumentException("Module destination [{$id}] already exists.");
            }
        }
    }

    private function assertConflicts(array $manifest, string $table): void
    {
        $namespace = strtolower($manifest['metadata']['namespace']);
        if (in_array($namespace, ['insite\\modules\\demo', 'insite\\modules\\positions', 'insite\\modules\\frontendproof'], true)) {
            throw new InvalidArgumentException('Reserved module namespace.');
        }
        foreach ($this->catalog->all() as $module) {
            $existing = $module['metadata']['namespace'] ?? implode('\\', array_slice(explode('\\', $module['provider'] ?? ''), 0, 3));
            if ($module['id'] === $manifest['id'] || strtolower($existing) === $namespace) {
                throw new InvalidArgumentException("Module identifier or namespace conflicts with [{$module['id']}].");
            }
            foreach ($module['metadata']['database']->tables ?? [] as $ownedTable) {
                if (is_string($ownedTable) && strcasecmp($ownedTable, $table) === 0) {
                    throw new InvalidArgumentException("Declared database table conflicts with [{$module['id']}].");
                }
            }
        }
    }

    private function render(array $tokens): array
    {
        if (! is_dir($this->templateDirectory) || is_link($this->templateDirectory)) {
            throw new RuntimeException('Starter template directory is missing or unsafe.');
        }
        $files = [];
        $seen = [];
        $root = realpath($this->templateDirectory);
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                throw new RuntimeException('Starter template may not contain symbolic links.');
            }
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.stub')) {
                continue;
            }
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1, -5));
            $path = strtr($relative, $tokens);
            if (! preg_match('~^[A-Za-z0-9_/-]+(?:\.[A-Za-z0-9_-]+)+$~D', $path)
                || in_array('..', explode('/', $path), true) || isset($seen[strtolower($path)])) {
                throw new RuntimeException('Invalid or duplicate rendered template path.');
            }
            $contents = file_get_contents($file->getPathname());
            if ($contents === false) {
                throw new RuntimeException('Unable to read starter template.');
            }
            // Check unknown tokens before substitution so quoted display names remain literal.
            preg_match_all('/\{\{[A-Z_]+\}\}/', $contents, $matches);
            if (array_diff($matches[0], array_keys($tokens)) !== []) {
                throw new RuntimeException('Unknown starter template token.');
            }
            $rendered = strtr($contents, $tokens);
            if (str_ends_with($path, '.php')) {
                token_get_all($rendered, TOKEN_PARSE);
            }
            $seen[strtolower($path)] = true;
            $files[$path] = $rendered;
        }
        ksort($files);
        return $files;
    }

    private function removeTree(string $root): void
    {
        if (! is_dir($root) || is_link($root)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $file) {
            if ($file->isDir() && ! $file->isLink()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($root);
    }
}
