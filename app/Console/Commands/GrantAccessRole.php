<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\AccessControl\Models\Role;
use Modules\Users\Models\User;

class GrantAccessRole extends Command
{
    protected $signature = 'oauth-client:grant-role
        {email : Email address synchronized from the OAuth server}
        {role=access-manager : API role to grant}';

    protected $description = 'Grant an RBAC role to a locally synchronized OAuth user';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $roleName = (string) $this->argument('role');
        $role = Role::query()
            ->where('guard_name', 'api')
            ->where('name', $roleName)
            ->first();

        if (! $role) {
            $this->components->error("The API role [{$roleName}] does not exist.");

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $this->components->error(
                "User [{$email}] must sign in once before a role can be granted.",
            );

            return self::FAILURE;
        }

        $user->assignRole($role);
        $this->components->info("Granted [{$roleName}] to [{$email}].");

        return self::SUCCESS;
    }
}
