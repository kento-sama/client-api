<?php

namespace Modules\AccessControl\Repositories;

use Modules\AccessControl\Models\Permission;

class PermissionRepository
{
    public function all(): iterable
    {
        return Permission::query()
            ->where('guard_name', 'api')
            ->orderBy('name')
            ->get();
    }

    public function findOrFail(int $id): Permission
    {
        return Permission::query()->where('guard_name', 'api')->findOrFail($id);
    }

    public function create(array $data): Permission
    {
        return Permission::create([
            'name' => $data['name'],
            'guard_name' => 'api',
        ]);
    }

    public function update(Permission $permission, array $data): Permission
    {
        $permission->update($data);

        return $permission->fresh();
    }

    public function delete(Permission $permission): void
    {
        $permission->delete();
    }
}
