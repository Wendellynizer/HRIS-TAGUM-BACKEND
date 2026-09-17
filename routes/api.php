<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HrisUserController;
use App\Models\ModuleAccess;
use Illuminate\Support\Facades\Route;

require __DIR__.'/api/pds.php';
require __DIR__.'/api/employeeProfile.php';
require __DIR__.'/api/serviceRecord.php';
require __DIR__.'/api/serviceChangeRequest.php';
require __DIR__.'/api/userManagement.php';
require __DIR__.'/api/lookups.php';
require __DIR__.'/api/userProfile.php';
require __DIR__.'/api/libraries.php';

// TODO: Add throttling middleware to prevent brute force and DoS attacks
Route::post('/login', [AuthController::class, 'login'])
    ->name('login');

// Route::post('/register', [AuthController::class, 'register'])
//     ->middleware('auth:sanctum')
//     ->name('register');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('logout');

Route::get('/me', [HrisUserController::class, 'me'])
    ->middleware(['auth:sanctum', 'isActive'])
    ->name('me');

// Route::get('/modules', function () {
//     $modules = ModuleAccess::all();

//     return response()->json($modules);
// });
