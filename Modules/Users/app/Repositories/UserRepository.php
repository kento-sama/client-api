<?php

namespace Modules\Users\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Users\Models\User;

class UserRepository
{
    public function findByCentralAuthId(string $centralAuthId): ?User
    {
        return User::query()->where('central_auth_id', $centralAuthId)->first();
    }

    public function findByCentralAuthIdOrFail(string $centralAuthId): User
    {
        return User::query()->where('central_auth_id', $centralAuthId)->firstOrFail();
    }

    public function findByCentralAuthIds(array $centralAuthIds): Collection
    {
        return User::query()
            ->whereIn('central_auth_id', $centralAuthIds)
            ->with('roles:id,name,guard_name')
            ->get()
            ->keyBy('central_auth_id');
    }

    public function syncFromCentralAuth(array $centralAuthUser): User
    {
        return DB::transaction(function () use ($centralAuthUser) {
            $centralAuthId = (string) $centralAuthUser['id'];
            $user = User::query()->firstOrCreate(
                ['central_auth_id' => $centralAuthId],
                [
                    'first_name' => $centralAuthUser['first_name'] ?? null,
                    'middle_name' => $centralAuthUser['middle_name'] ?? null,
                    'last_name' => $centralAuthUser['last_name'] ?? null,
                    'email' => strtolower($centralAuthUser['email']),
                    'status' => $centralAuthUser['status'] ?? 'active',
                ],
            );

            $user->forceFill([
                'first_name' => $centralAuthUser['first_name'] ?? $user->first_name,
                'middle_name' => $centralAuthUser['middle_name'] ?? $user->middle_name,
                'last_name' => $centralAuthUser['last_name'] ?? $user->last_name,
                'email' => strtolower($centralAuthUser['email']),
                'status' => $centralAuthUser['status'] ?? $user->status,
                'email_verified_at' => $centralAuthUser['email_verified_at'] ?? $user->email_verified_at,
            ])->save();

            if (! $user->roles()->exists()) {
                $user->assignRole('member');
            }

            if (($centralAuthUser['is_admin'] ?? false) === true) {
                $user->syncRoles(['super-admin']);
            }

            return $user;
        });
    }
}
