<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/api/pds.php';
require __DIR__.'/api/employeeProfile.php';
require __DIR__.'/api/serviceRecord.php';
require __DIR__.'/api/serviceChangeRequest.php';
require __DIR__.'/api/lookups.php';

// TODO: Add throttling middleware to prevent brute force attacks
Route::post('/login', [AuthController::class, 'login'])
    ->name('login');

// Route::post('/register', [AuthController::class, 'register'])
//     ->middleware('auth:sanctum')
//     ->name('register');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('logout');

Route::get('/me', [AuthController::class, 'me'])
    ->middleware('auth:sanctum')
    ->name('me');

// ! test only
Route::post('/test-file-upload', function (Request $request) {
    $file = $request->file('file');
    dd($file);
    $file->store('uploads');

    return response()->json([
        'message' => 'File uploaded successfully',
    ]);
});
