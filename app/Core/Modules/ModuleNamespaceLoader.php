<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use ReflectionClass;

/** Maps trusted local module namespaces without modifying Composer's generated files. */
final class ModuleNamespaceLoader
{
    private static array $roots = [];

    /** Build a read-only ownership map; never include PHP files during inspection. */
    public static function plan(array $modules): array
    {
        $owners = ['insite\\modules\\demo' => 'demo', 'insite\\modules\\positions' => 'positions'];
        $roots = [];

        foreach ($modules as $module) {
            $provider = $module['provider'];
            if ($provider === null) {
                continue;
            }

            $segments = explode('\\', $provider);
            $namespace = $module['metadata']['namespace'] ?? implode('\\', array_slice($segments, 0, 3));
            if (count($segments) < 4 || ! preg_match('/^Insite\\\\Modules\\\\[A-Za-z_][A-Za-z0-9_]*$/D', $namespace)
                || ! str_starts_with($provider, $namespace.'\\')) {
                throw new InvalidArgumentException("Invalid module namespace ownership for [{$module['id']}].");
            }

            $key = strtolower($namespace);
            if (isset($roots[$key]) || (isset($owners[$key]) && $owners[$key] !== $module['id'])) {
                throw new InvalidArgumentException("Module namespace conflict [{$namespace}] for [{$module['id']}].");
            }

            $root = realpath($module['path']);
            if ($root === false || ! is_dir($root) || is_link($module['path'])) {
                throw new InvalidArgumentException("Invalid module source directory [{$module['id']}].");
            }

            $owners[$key] = $module['id'];
            $roots[$key] = ['namespace' => $namespace, 'root' => $root, 'id' => $module['id']];
        }

        return $roots;
    }

    /** Replace rather than accumulate registrations across repeated application boots. */
    public static function register(array $roots): void
    {
        // PHP cannot unload a class. Refuse to remap an already loaded namespace to
        // a different source tree in a long-running process.
        foreach (array_merge(get_declared_classes(), get_declared_interfaces(), get_declared_traits()) as $class) {
            $entry = self::entry($class, $roots);
            if ($entry === null) {
                continue;
            }
            $reflection = new ReflectionClass($class);
            if ($reflection->isAnonymous()) {
                continue;
            }
            $file = $reflection->getFileName();
            $expected = self::file($class, $entry);
            if ($file === false || $expected === null || realpath($file) !== $expected) {
                throw new InvalidArgumentException("Loaded module class [{$class}] conflicts with its namespace owner. Restart the PHP process.");
            }
        }

        self::$roots = $roots;
        $callback = [self::class, 'load'];
        spl_autoload_unregister($callback);
        spl_autoload_register($callback, true, true);
    }

    public static function load(string $class): void
    {
        $entry = self::entry($class, self::$roots);
        if ($entry === null) {
            return;
        }

        $file = self::file($class, $entry);
        if ($file !== null) {
            require_once $file;
        }
    }

    /** Verify the expected provider file before class_exists can invoke another loader. */
    public static function assertProvider(string $provider, array $roots): string
    {
        $entry = self::entry($provider, $roots);
        $file = $entry === null ? null : self::file($provider, $entry);
        if ($file === null) {
            throw new InvalidArgumentException("Module provider [{$provider}] has no owned source file.");
        }

        return $file;
    }

    private static function entry(string $class, array $roots): ?array
    {
        $segments = explode('\\', $class);
        if (count($segments) < 4) {
            return null;
        }

        return $roots[strtolower(implode('\\', array_slice($segments, 0, 3)))] ?? null;
    }

    private static function file(string $class, array $entry): ?string
    {
        if (! str_starts_with($class, $entry['namespace'].'\\')) {
            return null;
        }
        $parts = explode('\\', substr($class, strlen($entry['namespace']) + 1));
        $path = $entry['root'];
        foreach ($parts as $index => $part) {
            if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $part)) {
                return null;
            }
            $name = $part.($index === count($parts) - 1 ? '.php' : '');
            // Check actual casing even on Windows; do not follow symlinks.
            if (! is_dir($path) || ! in_array($name, scandir($path) ?: [], true)) {
                return null;
            }
            $path .= DIRECTORY_SEPARATOR.$name;
            if (is_link($path)) {
                return null;
            }
        }
        $resolved = realpath($path);
        if ($resolved === false || ! is_file($resolved) || ! str_starts_with($resolved, $entry['root'].DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $resolved;
    }
}
