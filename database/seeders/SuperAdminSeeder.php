<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AccessControl\Models\Role;
use Modules\Users\Models\User;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::findOrCreate('super-admin', 'api');
        $centralAuthId = trim((string) env('SUPER_ADMIN_CENTRAL_AUTH_ID', ''));
        $email = strtolower(trim((string) env('SUPER_ADMIN_EMAIL', 'admin@example.com')));

        $user = null;

        if ($centralAuthId !== '') {
            $user = User::query()
                ->where('central_auth_id', $centralAuthId)
                ->first();
        } elseif ($email !== '') {
            $user = User::query()
                ->where('email', $email)
                ->first();
        }

        if (! $user) {
            $this->command?->warn(
                'Super-admin user is not synchronized yet. Sign in with the configured account, then rerun db:seed.'
            );

            return;
        }

        $user->assignRole($role);
        $this->command?->info("Granted [super-admin] to [{$user->email}].");
    }
}
