<?php

namespace Modules\AccessControl\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AccessControl\Services\UserRoleService;

class UserRoleController extends Controller
{
    public function __construct(private readonly UserRoleService $userRoles) {}

    public function update(Request $request, int $oauthId): JsonResponse
    {
        $data = $request->validate([
            'roles' => ['required', 'array'],
            'roles.*' => ['string', 'distinct', 'exists:roles,name'],
        ]);

        $user = $this->userRoles->update($oauthId, $data['roles'], $request->user());

        return response()->json([
            'user' => [
                'id' => $user->id,
                'oauth_id' => $user->oauth_id,
                'roles' => $user->getRoleNames()->values(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            ],
        ]);
    }
}
