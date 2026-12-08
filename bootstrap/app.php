<?php

use App\Exceptions\CentralAuthUnavailableException;
use App\Http\Middleware\AuthenticateCentralAuth;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RequestId::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'central_auth.auth' => AuthenticateCentralAuth::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (CentralAuthUnavailableException $exception) {
            report($exception);

            return response()->json([
                'message' => 'The authentication service is temporarily unavailable.',
                'error' => 'central_auth_unavailable',
            ], 502);
        });
    })->create();
