<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\PermissionCatalog;
use Illuminate\Database\Seeder;

/**
 * Seed katalog permission dan role sistem.
 * Idempotent: aman dijalankan berulang saat katalog bertambah.
 */
class AccessSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::all() as $data) {
            Permission::query()->updateOrCreate(
                ['key' => $data['key']],
                [
                    'module' => $data['module'],
                    'label' => $data['label'],
                    'is_sensitive' => $data['is_sensitive'] ?? false,
                ],
            );
        }

        $permissionIdsByKey = Permission::query()->pluck('id', 'key');

        foreach (PermissionCatalog::systemRoles() as $slug => $definition) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug, 'tenant_id' => null],
                ['name' => $definition['name'], 'is_system' => true],
            );

            $keys = $definition['permissions'] === '*'
                ? $permissionIdsByKey->keys()
                : collect($definition['permissions']);

            $role->permissions()->sync(
                $keys->map(fn (string $key) => $permissionIdsByKey[$key])->all(),
            );
        }
    }
}
