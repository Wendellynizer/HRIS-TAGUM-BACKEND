<?php

use App\Http\Controllers\PersonalInfoController;
use Illuminate\Support\Facades\Route;

Route::get('/pds', [PersonalInfoController::class, 'index'])
    ->name('personal-info.index');