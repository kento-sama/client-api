<?php

namespace Modules\AccessControl\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Users\Models\User;
use Modules\Users\Repositories\UserRepository;

class UserRoleService
{
    public function __construct(private readonly UserRepository $users) {}

    public function update(int $centralAuthId, array $roles, Authenticatable $currentUser): User
    {
        $user = $this->users->findByCentralAuthIdOrFail((string) $centralAuthId);
        $roles = array_values(array_unique($roles));

        abort_if(
            $user->is($currentUser) && ! in_array('access-manager', $roles, true),
            422,
            'You cannot remove your own access-manager role.',
        );
        abort_if($roles === [], 422, 'A user must have at least one role.');

        $user->syncRoles($roles);

        return $user;
    }
}
