<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Employee\ActiveEmployeeController;
use App\Http\Controllers\HrisUserController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/api/pdsUpdates.php';
require __DIR__ . '/api/pds.php';
require __DIR__ . '/api/employeeProfile.php';
require __DIR__ . '/api/serviceRecord.php';
require __DIR__ . '/api/serviceChangeRequest.php';
require __DIR__ . '/api/userManagement.php';
require __DIR__ . '/api/lookups.php';
require __DIR__ . '/api/userProfile.php';
require __DIR__ . '/api/libraries.php';
require __DIR__ . '/api/announcement.php';
require __DIR__ . '/api/activityLogs.php';
require __DIR__ . '/api/reports.php';
require __DIR__ . '/api/notification.php';
require __DIR__ . '/api/dashboard.php';
require __DIR__ . '/api/notices.php';
require __DIR__ . '/api/renewal.php';
require __DIR__ . '/api/appointments.php';
require __DIR__ . '/api/drafts.php';
require __DIR__ . '/api/documents.php';

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('logout');

Route::get('/me', [HrisUserController::class, 'me'])
    ->middleware(['auth:sanctum', 'isActive'])
    ->name('me');

Route::get('/test', [ActiveEmployeeController::class, 'index']);
