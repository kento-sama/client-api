<?php

namespace App\Http\Middleware;

use App\Services\CentralAuthGateway;
use Closure;
use Illuminate\Http\Request;
use Modules\Users\Repositories\UserRepository;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCentralAuth
{
    public function __construct(
        private readonly CentralAuthGateway $centralAuth,
        private readonly UserRepository $users,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'message' => 'Unauthenticated.',
                'error' => 'missing_token',
            ], 401);
        }

        $response = $this->centralAuth->user($token);

        if (\in_array($response->status(), [401, 403], true)) {
            return response()->json([
                'message' => 'The access token is invalid or expired.',
                'error' => 'invalid_token',
            ], 401);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => 'The authentication service returned an unsuccessful response.',
                'error' => 'central_auth_unavailable',
            ], 502);
        }

        $identity = $response->json();
        $centralAuthUser = $identity['user'] ?? null;
        if (! \is_array($identity)
            || ! \is_array($centralAuthUser)
            || ! isset($centralAuthUser['id'], $centralAuthUser['email'])) {
            return response()->json([
                'message' => 'The authentication service returned an invalid identity.',
                'error' => 'invalid_identity',
            ], 502);
        }

        $user = $this->users->syncFromCentralAuth($centralAuthUser);

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('central_auth_user', $centralAuthUser);
        $request->attributes->set('central_auth_access_token', $token);

        return $next($request);
    }
}
