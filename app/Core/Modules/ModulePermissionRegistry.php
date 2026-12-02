<?php

namespace App\Core\Modules;

use App\Models\Permission;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Explicit registration for trusted local modules. Never grants or deletes permissions. */
final class ModulePermissionRegistry
{
    public function __construct(private readonly ModuleCatalog $catalog) {}

    public function preview(string $id): array
    {
        return $this->plan($id, false);
    }

    public function register(string $id): array
    {
        return DB::transaction(function () use ($id) {
            $plan = $this->plan($id, true);
            foreach ($plan as $entry) {
                if ($entry['action'] === 'create') {
                    $permission = new Permission;
                    $permission->forceFill($entry['attributes'])->save();
                } elseif ($entry['action'] === 'update') {
                    Permission::query()->whereKey($entry['row_id'])->firstOrFail()
                        ->forceFill($entry['attributes'])->save();
                }
            }

            return $plan;
        });
    }

    private function plan(string $id, bool $lock): array
    {
        $module = $this->catalog->find($id);
        if ($module === null) {
            throw new InvalidArgumentException("Unknown module [{$id}].");
        }
        $entries = ModulePermissionDefinitions::validate($id, $module['metadata']['permissions'] ?? []);
        $plan = [];
        foreach ($entries as $entry) {
            // Query using the database collation as well as case-folded comparison
            // (SQLite and some deployments use case-sensitive unique constraints).
            $query = Permission::query()->where(function ($query) use ($entry) {
                $query->where('name', $entry->id)->orWhereRaw('LOWER(name) = ?', [$entry->id]);
            });
            $matches = ($lock ? $query->lockForUpdate() : $query)->get();
            $existing = $matches->first();
            if ($matches->count() > 1 || ($existing && ($existing->name !== $entry->id || $existing->module_owner !== $id))) {
                throw new InvalidArgumentException("Permission conflict [{$entry->id}]; existing permission is not owned by module [{$id}].");
            }
            $attributes = [
                'name' => $entry->id,
                'module_owner' => $id,
                'group_name' => 'Module: '.$id,
                'label' => $entry->label,
                'description' => $entry->description ?? null,
                'is_system' => false,
                'is_locked' => true,
            ];
            if (strlen($attributes['group_name']) > 255) {
                throw new InvalidArgumentException("Module identifier too long for permission group [{$id}].");
            }
            $action = 'create';
            if ($existing) {
                // Normalize database boolean representations for this comparison only.
                $existing->mergeCasts(['is_system' => 'boolean', 'is_locked' => 'boolean']);
                $action = $existing->forceFill($attributes)->isDirty() ? 'update' : 'unchanged';
            }
            $plan[] = ['action' => $action, 'row_id' => $existing?->id, 'attributes' => $attributes];
        }

        return $plan;
    }
}
