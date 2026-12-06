<?php

namespace Modules\AccessControl\Services;

use Modules\AccessControl\Models\Role;
use Modules\AccessControl\Repositories\RoleRepository;

class RoleService
{
    public function __construct(private readonly RoleRepository $roles) {}

    public function all(): iterable
    {
        return $this->roles->all();
    }

    public function find(int $id): Role
    {
        return $this->roles->findOrFail($id)->load('permissions');
    }

    public function create(array $data): Role
    {
        return $this->roles->create($data)->load('permissions');
    }

    public function update(int $id, array $data): Role
    {
        $role = $this->roles->findOrFail($id);
        abort_if(
            in_array($role->name, ['member', 'access-manager'], true)
                && isset($data['name']),
            422,
            'Reserved roles cannot be renamed.',
        );

        return $this->roles->update($role, $data);
    }

    public function delete(int $id): void
    {
        $role = $this->roles->findOrFail($id);
        abort_if(in_array($role->name, ['member', 'access-manager'], true), 422, 'Reserved roles cannot be deleted.');
        abort_if($role->users()->exists(), 422, 'The role is assigned to users and cannot be deleted.');

        $this->roles->delete($role);
    }
}
