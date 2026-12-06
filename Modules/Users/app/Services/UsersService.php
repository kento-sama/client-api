<?php

namespace Modules\Users\Services;

use App\Services\CentralAuthGateway;
use Illuminate\Http\JsonResponse;
use Modules\Users\Repositories\UserRepository;

class UsersService
{
    public function __construct(
        private readonly CentralAuthGateway $centralAuth,
        private readonly UserRepository $users,
    ) {}

    public function index(array $query): JsonResponse
    {
        $response = $this->centralAuth->get('/users', $query);
        $data = $response->getData(true);

        if ($response->isSuccessful() && isset($data['users']['data']) && is_array($data['users']['data'])) {
            $ids = collect($data['users']['data'])
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
            $localUsers = $this->users->findByCentralAuthIds($ids);

            $data['users']['data'] = collect($data['users']['data'])->map(function (array $centralAuthUser) use ($localUsers) {
                $local = $localUsers->get((string) $centralAuthUser['id']);
                $centralAuthUser['roles'] = $local?->getRoleNames()->values()->all() ?? [];

                return $centralAuthUser;
            })->all();
        }

        return response()->json($data, $response->getStatusCode());
    }

    public function show(int $id): JsonResponse
    {
        $response = $this->centralAuth->get("/users/{$id}");
        $data = $response->getData(true);

        if ($response->isSuccessful()) {
            $local = $this->users->findByCentralAuthId((string) $id)?->load('roles:id,name,guard_name');
            $data['user']['roles'] = $local?->getRoleNames()->values()->all() ?? [];
        }

        return response()->json($data, $response->getStatusCode());
    }

    public function update(int $id, array $data): JsonResponse
    {
        return $this->centralAuth->patch("/users/{$id}", $data);
    }

    public function delete(int $id): JsonResponse
    {
        return $this->centralAuth->delete("/users/{$id}");
    }
}
