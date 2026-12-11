<?php

namespace Tests\Unit;

use Mockery;
use Modules\AccessControl\Models\Role;
use Modules\AccessControl\Repositories\RoleRepository;
use Modules\AccessControl\Services\RoleService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoleProtectionTest extends TestCase
{
    public function test_reserved_roles_cannot_be_renamed_or_deleted(): void
    {
        $repository = Mockery::mock(RoleRepository::class);
        $roles = new RoleService($repository);

        foreach (['member', 'user-manager', 'access-manager', 'super-admin'] as $index => $name) {
            $role = new Role;
            $role->setRawAttributes([
                'id' => $index + 1,
                'name' => $name,
                'guard_name' => 'api',
            ]);
            $repository->shouldReceive('findOrFail')
                ->twice()
                ->with($role->id)
                ->andReturn($role);

            try {
                $roles->update($role->id, ['name' => "{$name}-renamed"]);
                $this->fail("The {$name} role was unexpectedly renamed.");
            } catch (HttpException $exception) {
                $this->assertSame(422, $exception->getStatusCode());
            }

            try {
                $roles->delete($role->id);
                $this->fail("The {$name} role was unexpectedly deleted.");
            } catch (HttpException $exception) {
                $this->assertSame(422, $exception->getStatusCode());
            }
        }
    }
}
