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
        private readonly CentralAuthGateway $oauth,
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

        $identity = $this->oauth->user($token);

        if (! $identity) {
            return response()->json([
                'message' => 'The access token is invalid or expired.',
                'error' => 'invalid_token',
            ], 401);
        }

        $oauthUser = $identity['user'] ?? null;
        if (! is_array($oauthUser) || ! isset($oauthUser['id'], $oauthUser['email'])) {
            return response()->json([
                'message' => 'The authentication service returned an invalid identity.',
                'error' => 'invalid_identity',
            ], 502);
        }

        $user = $this->users->syncFromOAuth($oauthUser);

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('oauth_user', $oauthUser);
        $request->attributes->set('oauth_access_token', $token);

        return $next($request);
    }
}
