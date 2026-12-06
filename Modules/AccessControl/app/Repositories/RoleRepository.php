<?php

namespace Modules\AccessControl\Repositories;

use Modules\AccessControl\Models\Role;

class RoleRepository
{
    public function all(): iterable
    {
        return Role::query()
            ->where('guard_name', 'api')
            ->with('permissions:id,name,guard_name')
            ->orderBy('name')
            ->get();
    }

    public function findOrFail(int $id): Role
    {
        return Role::query()->where('guard_name', 'api')->findOrFail($id);
    }

    public function create(array $data): Role
    {
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'api']);
        $role->syncPermissions($data['permissions'] ?? []);

        return $role;
    }

    public function update(Role $role, array $data): Role
    {
        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }
        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions']);
        }

        return $role->fresh('permissions');
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}
