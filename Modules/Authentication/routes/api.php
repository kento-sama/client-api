<?php

use Illuminate\Support\Facades\Route;
use Modules\Authentication\Http\Controllers\AuthenticationController;

Route::prefix('v1/auth')->group(function () {
    Route::middleware('throttle:central_auth-auth')->group(function () {
        Route::get('/client', [AuthenticationController::class, 'client']);
        Route::post('/signup', [AuthenticationController::class, 'signup']);
        Route::post('/login', [AuthenticationController::class, 'login']);
        Route::post('/token/refresh', [AuthenticationController::class, 'refresh']);
        Route::post('/two-factor/verify', [AuthenticationController::class, 'verifyTwoFactor']);
    });

    Route::middleware(['central_auth.auth', 'throttle:central_auth-api'])->group(function () {
        Route::get('/me', [AuthenticationController::class, 'me']);
        Route::post('/logout', [AuthenticationController::class, 'logout']);
        Route::post('/two-factor', [AuthenticationController::class, 'enableTwoFactor']);
        Route::post('/two-factor/confirm', [AuthenticationController::class, 'confirmAuthenticator']);
        Route::delete('/two-factor', [AuthenticationController::class, 'disableTwoFactor']);
    });
});
