<?php

namespace Modules\Authentication\Services;

use App\Services\OAuthGateway;
use Illuminate\Http\JsonResponse;

class AuthenticationService
{
    public function __construct(private readonly OAuthGateway $oauth) {}

    public function client(): JsonResponse
    {
        return $this->oauth->get('/oauth/client');
    }

    public function signup(array $data): JsonResponse
    {
        return $this->oauth->post('/oauth/signup', $data);
    }

    public function login(array $data): JsonResponse
    {
        return $this->oauth->post('/oauth/login', $data);
    }

    public function refresh(array $data): JsonResponse
    {
        return $this->oauth->post('/oauth/token/refresh', $data);
    }

    public function verifyTwoFactor(array $data): JsonResponse
    {
        return $this->oauth->post('/oauth/two-factor/verify', $data);
    }

    public function logout(string $accessToken): JsonResponse
    {
        return $this->oauth->post('/oauth/logout', [], $accessToken);
    }

    public function enableTwoFactor(array $data, string $accessToken): JsonResponse
    {
        return $this->oauth->post('/oauth/two-factor', $data, $accessToken);
    }

    public function confirmAuthenticator(array $data, string $accessToken): JsonResponse
    {
        return $this->oauth->post('/oauth/two-factor/confirm', $data, $accessToken);
    }

    public function disableTwoFactor(array $data, string $accessToken): JsonResponse
    {
        return $this->oauth->delete('/oauth/two-factor', $data, $accessToken);
    }
}
