<?php

namespace Modules\Users\Services;

use App\Services\CentralAuthGateway;
use Illuminate\Http\JsonResponse;
use Modules\Users\Repositories\UserRepository;

class UsersService
{
    public function __construct(
        private readonly CentralAuthGateway $oauth,
        private readonly UserRepository $users,
    ) {}

    public function index(array $query): JsonResponse
    {
        $response = $this->oauth->get('/users', $query);
        $data = $response->getData(true);

        if ($response->isSuccessful() && isset($data['users']['data']) && is_array($data['users']['data'])) {
            $ids = collect($data['users']['data'])
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
            $localUsers = $this->users->findByOauthIds($ids);

            $data['users']['data'] = collect($data['users']['data'])->map(function (array $oauthUser) use ($localUsers) {
                $local = $localUsers->get((string) $oauthUser['id']);
                $oauthUser['roles'] = $local?->getRoleNames()->values()->all() ?? [];

                return $oauthUser;
            })->all();
        }

        return response()->json($data, $response->getStatusCode());
    }

    public function show(int $id): JsonResponse
    {
        $response = $this->oauth->get("/users/{$id}");
        $data = $response->getData(true);

        if ($response->isSuccessful()) {
            $local = $this->users->findByOauthId((string) $id)?->load('roles:id,name,guard_name');
            $data['user']['roles'] = $local?->getRoleNames()->values()->all() ?? [];
        }

        return response()->json($data, $response->getStatusCode());
    }

    public function update(int $id, array $data): JsonResponse
    {
        return $this->oauth->patch("/users/{$id}", $data);
    }

    public function delete(int $id): JsonResponse
    {
        return $this->oauth->delete("/users/{$id}");
    }
}
