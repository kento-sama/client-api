<?php

namespace Modules\Users\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Users\Models\User;

class UserRepository
{
    public function findByOauthId(string $oauthId): ?User
    {
        return User::query()->where('oauth_id', $oauthId)->first();
    }

    public function findByOauthIdOrFail(string $oauthId): User
    {
        return User::query()->where('oauth_id', $oauthId)->firstOrFail();
    }

    public function findByOauthIds(array $oauthIds): Collection
    {
        return User::query()
            ->whereIn('oauth_id', $oauthIds)
            ->with('roles:id,name,guard_name')
            ->get()
            ->keyBy('oauth_id');
    }

    public function syncFromOAuth(array $oauthUser): User
    {
        return DB::transaction(function () use ($oauthUser) {
            $oauthId = (string) $oauthUser['id'];
            $user = User::query()->firstOrCreate(
                ['oauth_id' => $oauthId],
                [
                    'first_name' => $oauthUser['first_name'] ?? null,
                    'middle_name' => $oauthUser['middle_name'] ?? null,
                    'last_name' => $oauthUser['last_name'] ?? null,
                    'email' => strtolower($oauthUser['email']),
                    'status' => $oauthUser['status'] ?? 'active',
                ],
            );

            $user->forceFill([
                'first_name' => $oauthUser['first_name'] ?? $user->first_name,
                'middle_name' => $oauthUser['middle_name'] ?? $user->middle_name,
                'last_name' => $oauthUser['last_name'] ?? $user->last_name,
                'email' => strtolower($oauthUser['email']),
                'status' => $oauthUser['status'] ?? $user->status,
                'email_verified_at' => $oauthUser['email_verified_at'] ?? $user->email_verified_at,
            ])->save();

            if (! $user->roles()->exists()) {
                $user->assignRole('member');
            }

            return $user;
        });
    }
}
