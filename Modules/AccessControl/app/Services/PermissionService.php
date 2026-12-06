<?php

namespace Modules\AccessControl\Services;

use Modules\AccessControl\Models\Permission;
use Modules\AccessControl\Repositories\PermissionRepository;

class PermissionService
{
    public function __construct(private readonly PermissionRepository $permissions) {}

    public function all(): iterable
    {
        return $this->permissions->all();
    }

    public function find(int $id): Permission
    {
        return $this->permissions->findOrFail($id);
    }

    public function create(array $data): Permission
    {
        return $this->permissions->create($data);
    }

    public function update(int $id, array $data): Permission
    {
        $permission = $this->permissions->findOrFail($id);
        abort_if(
            ($permission->roles()->exists() || $permission->users()->exists())
                && $data['name'] !== $permission->name,
            422,
            'An assigned permission cannot be renamed.',
        );

        return $this->permissions->update($permission, $data);
    }

    public function delete(int $id): void
    {
        $permission = $this->permissions->findOrFail($id);
        abort_if($permission->roles()->exists() || $permission->users()->exists(), 422, 'The permission is in use.');

        $this->permissions->delete($permission);
    }
}
