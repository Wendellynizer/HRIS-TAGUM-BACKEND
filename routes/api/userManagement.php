<?php

use App\Http\Controllers\Superadmin\UserManagementController;
use App\Http\Controllers\Superadmin\UserPermissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('/users')
    ->middleware([
        'auth:sanctum',
        'isActive',
        'role:superadmin',
    ])
    ->name('users.')
    ->group(function () {

        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('/{user}', [UserManagementController::class, 'show'])->name('show');
        Route::post('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::post('/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('reset-password');
        Route::post('/{user}/toggle-account-status', [UserManagementController::class, 'toggleAccountStatus'])->name('toggle-account-status');

        Route::get('/{user}/permissions', [UserPermissionController::class, 'getPermissions'])->name('get-permissions');
        Route::post('/{user}/permissions', [UserPermissionController::class, 'updatePermissions'])->name('update-permissions');
    });
