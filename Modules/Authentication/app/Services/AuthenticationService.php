<?php

namespace Modules\Authentication\Services;

use App\Services\CentralAuthGateway;
use Illuminate\Http\JsonResponse;

class AuthenticationService
{
    public function __construct(private readonly CentralAuthGateway $centralAuth) {}

    public function client(): JsonResponse
    {
        return $this->centralAuth->get('/clients/current');
    }

    public function signup(array $data): JsonResponse
    {
        return $this->centralAuth->post('/auth/signup', $data);
    }

    public function login(array $data): JsonResponse
    {
        return $this->centralAuth->post('/auth/login', $data);
    }

    public function refresh(array $data): JsonResponse
    {
        return $this->centralAuth->post('/auth/token/refresh', $data);
    }

    public function verifyTwoFactor(array $data): JsonResponse
    {
        return $this->centralAuth->post('/auth/two-factor/verify', $data);
    }

    public function logout(string $accessToken): JsonResponse
    {
        return $this->centralAuth->post('/auth/logout', [], $accessToken);
    }

    public function enableTwoFactor(array $data, string $accessToken): JsonResponse
    {
        return $this->centralAuth->post('/auth/two-factor', $data, $accessToken);
    }

    public function confirmAuthenticator(array $data, string $accessToken): JsonResponse
    {
        return $this->centralAuth->post('/auth/two-factor/confirm', $data, $accessToken);
    }

    public function disableTwoFactor(array $data, string $accessToken): JsonResponse
    {
        return $this->centralAuth->delete('/auth/two-factor', $data, $accessToken);
    }
}
