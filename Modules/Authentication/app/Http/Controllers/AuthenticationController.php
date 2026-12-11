<?php

namespace Modules\Authentication\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Modules\Authentication\Services\AuthenticationService;

class AuthenticationController extends Controller
{
    public function __construct(private readonly AuthenticationService $authentication) {}

    public function client(): JsonResponse
    {
        return $this->authentication->client();
    }

    public function signup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
            'password_confirmation' => ['required', 'string'],
        ]);

        return $this->authentication->signup($data);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string'],
        ]);

        return $this->authentication->login($data);
    }

    public function refresh(Request $request): JsonResponse
    {
        $data = $request->validate([
            'refresh_token' => ['required', 'string', 'max:1024'],
        ]);

        return $this->authentication->refresh($data);
    }

    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:32'],
        ]);

        return $this->authentication->verifyTwoFactor($data);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $request->attributes->get('central_auth_user'),
            'authorization' => [
                'roles' => $user->getRoleNames()->values(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            ],
            'project_client_id' => config('central_auth.client_id'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        return $this->authentication->logout($request->attributes->get('central_auth_access_token'));
    }

    public function enableTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'method' => ['required', 'in:email,authenticator'],
        ]);

        return $this->authentication->enableTwoFactor($data, $request->attributes->get('central_auth_access_token'));
    }

    public function confirmAuthenticator(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        return $this->authentication->confirmAuthenticator($data, $request->attributes->get('central_auth_access_token'));
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        return $this->authentication->disableTwoFactor($data, $request->attributes->get('central_auth_access_token'));
    }
}
