<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\PermissionController;

// AUTH
Route::prefix('v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// API V1
Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function () {

        // USERS
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.read');

        Route::get('/users/{id}', [UserController::class, 'show'])
            ->middleware('permission:users.read');

        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create');

        Route::put('/users/{id}', [UserController::class, 'update'])
            ->middleware('permission:users.update');

        Route::delete('/users/{id}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete');

        // ROLES
        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.read');
        Route::get('/roles_paging', [RoleController::class, 'roles_paging'])
            ->middleware('permission:roles.read');
        Route::get('/roles/{id}', [RoleController::class, 'show'])
            ->middleware('permission:roles.read');

        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.create');

        Route::put('/roles/{id}', [RoleController::class, 'update'])
            ->middleware('permission:roles.update');

        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.delete');

        // PERMISSIONS
        Route::get('/permissions', [PermissionController::class, 'index'])
            ->middleware('permission:permissions.read');
    });