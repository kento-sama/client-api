<?php

namespace Tests\Feature;

use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Users\Repositories\UserRepository;
use Tests\TestCase;

class ClientOwnerSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_owner_is_synchronized_as_a_local_super_admin(): void
    {
        $this->seed(AccessControlSeeder::class);
        $repository = app(UserRepository::class);
        $identity = [
            'id' => '8f0bc5f0-2b12-4c50-8f04-4ab45e5e4fef',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.test',
            'status' => 'active',
            'is_admin' => true,
            'email_verified_at' => null,
        ];

        $user = $repository->syncFromCentralAuth($identity);

        $this->assertTrue($user->hasRole('super-admin', 'api'));
        $this->assertFalse($user->hasRole('member', 'api'));
    }

    public function test_regular_user_is_synchronized_as_a_member(): void
    {
        $this->seed(AccessControlSeeder::class);
        $repository = app(UserRepository::class);

        $user = $repository->syncFromCentralAuth([
            'id' => 'f2d2b4e4-1dcb-4eec-9b11-4a4b6e9a37de',
            'first_name' => 'Grace',
            'last_name' => 'Hopper',
            'email' => 'grace@example.test',
            'status' => 'active',
            'is_admin' => false,
            'email_verified_at' => null,
        ]);

        $this->assertTrue($user->hasRole('member', 'api'));
        $this->assertFalse($user->hasRole('super-admin', 'api'));
    }
}
