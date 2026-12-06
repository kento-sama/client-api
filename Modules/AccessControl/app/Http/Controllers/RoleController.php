<?php

namespace Modules\AccessControl\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AccessControl\Services\RoleService;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roles) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'roles' => $this->roles->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'distinct', 'exists:permissions,name'],
        ]);

        return response()->json(['role' => $this->roles->create($data)], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['role' => $this->roles->find($id)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100', "unique:roles,name,{$role->id}"],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'distinct', 'exists:permissions,name'],
        ]);

        return response()->json(['role' => $this->roles->update($id, $data)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->roles->delete($id);

        return response()->json(['message' => 'The role has been deleted.']);
    }
}
