<?php

namespace Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Users\Services\UsersService;

class UsersController extends Controller
{
    public function __construct(private readonly UsersService $users) {}

    public function index(Request $request): JsonResponse
    {
        $query = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'in:active,suspended,deleted'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return $this->users->index($query);
    }

    public function show(int $id): JsonResponse
    {
        return $this->users->show($id);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:255'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:active,suspended'],
            'email_verified_at' => ['sometimes', 'nullable', 'date'],
        ]);

        return $this->users->update($id, $data);
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->users->delete($id);
    }
}
