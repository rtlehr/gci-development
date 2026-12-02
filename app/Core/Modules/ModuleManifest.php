<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use JsonException;
use stdClass;

/** Pure metadata validation. Never loads providers or executes package code. */
final class ModuleManifest
{
    public static function parse(string $json, string $manifest = 'module.json'): array
    {
        try {
            $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Invalid module manifest [{$manifest}].", 0, $exception);
        }

        if (! $data instanceof stdClass) {
            throw new InvalidArgumentException("Module manifest must be an object [{$manifest}].");
        }

        $object = $data;
        $data = (array) $object;

        foreach (['id', 'name', 'version'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || trim($data[$field]) === '') {
                throw new InvalidArgumentException("Module manifest [{$manifest}] requires a non-empty string [{$field}].");
            }
        }

        if (! preg_match('/^[a-z][a-z0-9-]*$/D', $data['id'])) {
            throw new InvalidArgumentException("Invalid module identifier [{$data['id']}].");
        }

        if (! preg_match('/^\d+\.\d+\.\d+$/D', $data['version'])) {
            throw new InvalidArgumentException("Module [{$data['id']}] must declare a stable semantic version (major.minor.patch).");
        }

        $core = $data['core'] ?? null;
        if ($core !== null && (! is_string($core) || ! ModuleVersion::isValidConstraint($core))) {
            throw new InvalidArgumentException("Module [{$data['id']}] has an invalid Core version constraint.");
        }

        $requires = $data['requires'] ?? new stdClass;
        if ($requires instanceof stdClass) {
            $requires = (array) $requires;
        }
        if (! is_array($requires) || array_is_list($requires) && $requires !== []) {
            throw new InvalidArgumentException("Module [{$data['id']}] requires must be an object mapping IDs to version constraints.");
        }
        foreach ($requires as $dependency => $constraint) {
            if (! is_string($dependency) || ! preg_match('/^[a-z][a-z0-9-]*$/D', $dependency)
                || $dependency === $data['id'] || ! is_string($constraint)
                || ! ModuleVersion::isValidConstraint($constraint)) {
                throw new InvalidArgumentException("Invalid dependency declaration on module [{$data['id']}].");
            }
        }
        ksort($requires);

        $provider = $data['provider'] ?? null;
        if ($provider !== null && (! is_string($provider)
            || ! str_starts_with($provider, 'Insite\\Modules\\')
            || ! preg_match('/^[A-Za-z0-9_\\\\]+$/D', substr($provider, strlen('Insite\\Modules\\')))
            || str_ends_with($provider, '\\'))) {
            throw new InvalidArgumentException("Module [{$data['id']}] has an invalid provider class.");
        }

        $schema = array_key_exists('manifest_version', $data) ? $data['manifest_version'] : 1;
        if (! is_int($schema) || ! in_array($schema, [1, 2], true)) {
            throw new InvalidArgumentException("Unsupported manifest version [{$manifest}].");
        }
        $metadata = $schema === 2 ? self::extended($object, $manifest) : [];

        return ['manifest_version' => $schema, 'metadata' => $metadata, 'provider' => $provider,
            'id' => $data['id'],
            'name' => $data['name'],
            'version' => $data['version'],
            'requires' => $requires,
            'core' => $core,
        ];
    }

    private static function extended(stdClass $object, string $source): array
    {
        $data = (array) $object;
        $allowed = ['manifest_version', 'id', 'name', 'version', 'core', 'requires', 'provider', 'namespace', 'publisher', 'description', 'runtime', 'permissions', 'navigation', 'settings', 'routes', 'database', 'frontend'];
        foreach (array_keys($data) as $key) {
            if (! in_array($key, $allowed, true)) {
                throw new InvalidArgumentException("Unknown manifest field [{$key}] in [{$source}].");
            }
        }
        foreach (['namespace', 'publisher', 'core', 'provider'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key]) || trim($data[$key]) === '') {
                throw new InvalidArgumentException("Version 2 manifest requires [{$key}] in [{$source}].");
            }
        }
        $namespace = $data['namespace'];
        $segments = explode('\\', $namespace);
        if (count($segments) !== 3 || $segments[0] !== 'Insite' || $segments[1] !== 'Modules'
            || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $segments[2])
            || ! str_starts_with($data['provider'], $namespace.'\\')) {
            throw new InvalidArgumentException("Invalid module namespace or provider ownership [{$source}].");
        }
        foreach (explode('\\', $data['provider']) as $segment) {
            if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $segment)) {
                throw new InvalidArgumentException("Invalid provider class [{$source}].");
            }
        }
        if (array_key_exists('requires', $data) && ! $data['requires'] instanceof stdClass) {
            throw new InvalidArgumentException("Version 2 requires must be an object [{$source}].");
        }
        $metadata = ['namespace' => $namespace, 'publisher' => $data['publisher']];
        if (array_key_exists('description', $data)) {
            if (! is_string($data['description'])) {
                throw new InvalidArgumentException("Invalid description [{$source}].");
            }
            $metadata['description'] = $data['description'];
        }
        // Reserved extension sections: enforce container shape now; their detailed
        // contracts are introduced in the owning milestones before consumption.
        foreach (['runtime', 'settings', 'database', 'frontend'] as $key) {
            if (array_key_exists($key, $data)) {
                if (! $data[$key] instanceof stdClass) {
                    throw new InvalidArgumentException("Manifest [{$key}] must be an object [{$source}].");
                }
                $metadata[$key] = $data[$key];
            }
        }
        foreach (['permissions', 'navigation', 'routes'] as $key) {
            if (array_key_exists($key, $data)) {
                if (! is_array($data[$key]) || ! array_is_list($data[$key])) {
                    throw new InvalidArgumentException("Manifest [{$key}] must be a list [{$source}].");
                }
                foreach ($data[$key] as $entry) {
                    if (! $entry instanceof stdClass) {
                        throw new InvalidArgumentException("Manifest [{$key}] entries must be objects [{$source}].");
                    }
                }
                $metadata[$key] = $key === 'permissions'
                    ? ModulePermissionDefinitions::validate($data['id'], $data[$key])
                    : $data[$key];
            }
        }

        if (isset($metadata['navigation'])) {
            ModuleNavigationDefinitions::validate($data['id'], $metadata['navigation'], $metadata['permissions'] ?? []);
        }

        if (isset($metadata['settings'])) {
            ModuleSettingDefinitions::validate($data['id'], $metadata['settings'], $metadata['permissions'] ?? []);
        }

        if (isset($metadata['frontend'])) {
            ModuleFrontendDefinitions::validate($data['id'], $metadata['frontend'], $metadata['permissions'] ?? []);
        }

        return $metadata;
    }
}
