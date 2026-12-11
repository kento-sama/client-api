<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AccessControl\Models\Permission;
use Modules\AccessControl\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.view',
            'users.update',
            'users.delete',
            'roles.view',
            'roles.manage',
            'roles.assign',
            'permissions.view',
            'permissions.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'api');
        }

        Role::findOrCreate('member', 'api');

        Role::findOrCreate('user-manager', 'api')
            ->syncPermissions(['users.view', 'users.update']);

        Role::findOrCreate('access-manager', 'api')
            ->syncPermissions($permissions);

        Role::findOrCreate('super-admin', 'api')
            ->syncPermissions($permissions);
    }
}
