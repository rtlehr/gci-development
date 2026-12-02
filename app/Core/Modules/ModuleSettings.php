<?php

namespace App\Core\Modules;

use App\Services\CurrentUserContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

/** Server-side runtime settings and permission-checked administrative operations. */
final class ModuleSettings
{
    public function __construct(private readonly ModuleCatalog $catalog, private readonly CurrentUserContext $currentUser) {}

    /** Trusted server-side use only. Never share this result indiscriminately with Inertia. */
    public function get(string $module, string $key): mixed
    {
        $definition = $this->definition($this->definitions($module), $key);
        return $this->read($module, $key, $definition);
    }

    /** Return only manageable fields; sensitive values are never decrypted for this view. */
    public function forAdministration(string $module): array
    {
        $this->authorizeAdmin();
        $result = [];
        foreach ($this->definitions($module) as $key => $definition) {
            if (! $this->currentUser->hasPermission($definition->permission)) {
                continue;
            }
            $sensitive = $definition->sensitive ?? false;
            $result[$key] = [
                'definition' => (array) $definition,
                'value' => $sensitive ? null : $this->read($module, $key, $definition),
                'has_override' => $this->query($module, $key)->exists(),
            ];
        }
        return $result;
    }

    /** Validate the entire patch and authorize every key before writing anything. */
    public function update(string $module, #[\SensitiveParameter] array $values): void
    {
        $this->authorizeAdmin();
        $definitions = $this->definitions($module);
        $rows = [];
        foreach ($values as $key => $value) {
            $definition = $this->definition($definitions, (string) $key);
            $this->authorizeSetting($definition);
            ModuleSettingDefinitions::validateValue($key, $definition, $value);
            $rows[] = [
                'module_id' => $module, 'setting_key' => $key,
                'encrypted_value' => Crypt::encryptString(json_encode($value, JSON_THROW_ON_ERROR)),
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        if ($rows !== []) {
            // Composite primary key and upsert avoid duplicate rows on concurrent writes.
            DB::transaction(fn () => DB::table('module_settings')->upsert($rows, ['module_id', 'setting_key'], ['encrypted_value', 'updated_at']));
        }
    }

    public function reset(string $module, string $key): void
    {
        $this->authorizeAdmin();
        $definition = $this->definition($this->definitions($module), $key);
        $this->authorizeSetting($definition);
        if (($definition->required ?? false) && ! isset($definition->default)) {
            throw new InvalidArgumentException("Required setting [{$key}] has no default.");
        }
        $this->query($module, $key)->delete();
    }

    /** Required fields may be unset before installation. The installer will call this before activation. */
    public function missingRequired(string $module): array
    {
        $missing = [];
        foreach ($this->definitions($module) as $key => $definition) {
            if (($definition->required ?? false) && $this->read($module, $key, $definition) === null) {
                $missing[] = $key;
            }
        }
        return $missing;
    }

    private function definitions(string $module): array
    {
        $record = $this->catalog->find($module);
        if ($record === null) {
            throw new InvalidArgumentException("Unknown module [{$module}].");
        }
        return (array) ($record['metadata']['settings'] ?? []);
    }

    private function definition(array $definitions, string $key): stdClass
    {
        if (! isset($definitions[$key])) {
            throw new InvalidArgumentException('Unknown module setting.');
        }
        return $definitions[$key];
    }

    private function read(string $module, string $key, stdClass $definition): mixed
    {
        $encrypted = $this->query($module, $key)->value('encrypted_value');
        if ($encrypted === null) {
            return $definition->default ?? null;
        }
        $value = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
        ModuleSettingDefinitions::validateValue($key, $definition, $value);
        return $value;
    }

    private function query(string $module, string $key): \Illuminate\Database\Query\Builder
    {
        return DB::table('module_settings')->where('module_id', $module)->where('setting_key', $key);
    }

    private function authorizeAdmin(): void
    {
        if (! $this->currentUser->user() || ! $this->currentUser->hasPermission('view_admin')) {
            throw new AuthorizationException('Module settings administration is not permitted.');
        }
    }

    private function authorizeSetting(stdClass $definition): void
    {
        if (! $this->currentUser->hasPermission($definition->permission)) {
            throw new AuthorizationException('Module setting modification is not permitted.');
        }
    }
}
