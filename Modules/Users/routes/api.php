<?php

use Illuminate\Support\Facades\Route;
use Modules\Users\Http\Controllers\UsersController;

Route::middleware(['oauth.auth', 'throttle:oauth-api'])
    ->prefix('v1/users')
    ->group(function () {
        Route::get('/', [UsersController::class, 'index'])->middleware('permission:users.view,api');
        Route::get('/{id}', [UsersController::class, 'show'])
            ->whereNumber('id')
            ->middleware('permission:users.view,api');
        Route::patch('/{id}', [UsersController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:users.update,api');
        Route::delete('/{id}', [UsersController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('permission:users.delete,api');
    });
