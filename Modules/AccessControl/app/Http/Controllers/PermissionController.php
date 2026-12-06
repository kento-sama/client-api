<?php

namespace Modules\AccessControl\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AccessControl\Services\PermissionService;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionService $permissions) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'permissions' => $this->permissions->all(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:125', 'unique:permissions,name'],
        ]);

        return response()->json(['permission' => $this->permissions->create($data)], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['permission' => $this->permissions->find($id)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:125', "unique:permissions,name,{$permission->id}"],
        ]);

        return response()->json(['permission' => $this->permissions->update($id, $data)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->permissions->delete($id);

        return response()->json(['message' => 'The permission has been deleted.']);
    }
}
