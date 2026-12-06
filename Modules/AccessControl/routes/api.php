<?php

use Illuminate\Support\Facades\Route;
use Modules\AccessControl\Http\Controllers\PermissionController;
use Modules\AccessControl\Http\Controllers\RoleController;
use Modules\AccessControl\Http\Controllers\UserRoleController;

Route::middleware(['central_auth.auth', 'throttle:central_auth-api'])
    ->prefix('v1/access-control')
    ->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view,api');
        Route::get('/roles/{id}', [RoleController::class, 'show'])
            ->whereNumber('id')
            ->middleware('permission:roles.view,api');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.manage,api');
        Route::patch('/roles/{id}', [RoleController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:roles.manage,api');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('permission:roles.manage,api');

        Route::get('/permissions', [PermissionController::class, 'index'])
            ->middleware('permission:permissions.view,api');
        Route::get('/permissions/{id}', [PermissionController::class, 'show'])
            ->whereNumber('id')
            ->middleware('permission:permissions.view,api');
        Route::post('/permissions', [PermissionController::class, 'store'])
            ->middleware('permission:permissions.manage,api');
        Route::patch('/permissions/{id}', [PermissionController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:permissions.manage,api');
        Route::delete('/permissions/{id}', [PermissionController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('permission:permissions.manage,api');

        Route::put('/users/{centralAuthId}/roles', [UserRoleController::class, 'update'])
            ->whereNumber('centralAuthId')
            ->middleware('permission:roles.assign,api');
    });
