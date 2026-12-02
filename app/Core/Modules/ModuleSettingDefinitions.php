<?php

namespace App\Core\Modules;

use InvalidArgumentException;
use stdClass;

/** Pure manifest validation; never reads the database or executes module code. */
final class ModuleSettingDefinitions
{
    public static function validate(string $module, stdClass $settings, array $permissions): void
    {
        $ids = array_map(fn ($permission) => $permission->id, $permissions);
        if (strlen($module) > 100 || count((array) $settings) > 100) {
            throw new InvalidArgumentException('Module settings exceed supported limits.');
        }
        foreach ((array) $settings as $key => $definition) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) || ! $definition instanceof stdClass) {
                throw new InvalidArgumentException('Invalid module setting identifier or definition.');
            }
            $fields = (array) $definition;
            if (array_diff(array_keys($fields), ['type', 'label', 'description', 'permission', 'required', 'sensitive', 'default', 'options', 'min', 'max', 'max_length']) !== []
                || ! in_array($definition->type ?? null, ['string', 'integer', 'boolean', 'select'], true)
                || ! is_string($definition->label ?? null) || trim($definition->label) === '' || strlen($definition->label) > 255
                || ! in_array($definition->permission ?? null, $ids, true)) {
                throw new InvalidArgumentException("Invalid settings contract [{$module}.{$key}].");
            }
            foreach (['required', 'sensitive'] as $flag) {
                if (array_key_exists($flag, $fields) && ! is_bool($fields[$flag])) {
                    throw new InvalidArgumentException("Invalid setting flag [{$key}].");
                }
            }
            if (array_key_exists('description', $fields) && (! is_string($fields['description']) || strlen($fields['description']) > 2000)) {
                throw new InvalidArgumentException("Invalid setting description [{$key}].");
            }
            $type = $definition->type;
            foreach (['min', 'max', 'max_length', 'options'] as $field) {
                if (! array_key_exists($field, $fields)) {
                    continue;
                }
                $valid = match ($field) {
                    'min', 'max' => $type === 'integer' && is_int($fields[$field]),
                    'max_length' => $type === 'string' && is_int($fields[$field]) && $fields[$field] >= 1 && $fields[$field] <= 16000,
                    'options' => $type === 'select',
                };
                if (! $valid) {
                    throw new InvalidArgumentException("Invalid setting constraint [{$key}].");
                }
            }
            if (isset($definition->min, $definition->max) && $definition->min > $definition->max) {
                throw new InvalidArgumentException("Invalid setting range [{$key}].");
            }
            if ($type === 'select') {
                $options = $definition->options ?? null;
                if (! is_array($options) || ! array_is_list($options) || count($options) < 1 || count($options) > 100) {
                    throw new InvalidArgumentException("Invalid setting options [{$key}].");
                }
                foreach ($options as $option) {
                    if (! is_string($option) || trim($option) === '' || strlen($option) > 255) {
                        throw new InvalidArgumentException("Invalid setting option [{$key}].");
                    }
                }
                if (count(array_unique($options)) !== count($options)) {
                    throw new InvalidArgumentException("Duplicate setting options [{$key}].");
                }
            }
            if (array_key_exists('default', $fields) && $fields['default'] !== null) {
                if ($definition->sensitive ?? false) {
                    throw new InvalidArgumentException("Sensitive settings cannot contain manifest defaults [{$key}].");
                }
                self::validateValue($key, $definition, $fields['default']);
            }
        }
    }

    public static function validateValue(string $key, stdClass $definition, #[\SensitiveParameter] mixed $value): void
    {
        $valid = $value === null ? ! ($definition->required ?? false) : match ($definition->type) {
            'string' => is_string($value) && strlen($value) <= ($definition->max_length ?? 16000)
                && (! ($definition->required ?? false) || trim($value) !== ''),
            'integer' => is_int($value) && $value >= ($definition->min ?? PHP_INT_MIN) && $value <= ($definition->max ?? PHP_INT_MAX),
            'boolean' => is_bool($value),
            'select' => is_string($value) && in_array($value, $definition->options, true),
            default => false,
        };
        if (! $valid) {
            // Never include submitted values (which might be credentials) in errors.
            throw new InvalidArgumentException("Invalid value for module setting [{$key}].");
        }
    }
}
