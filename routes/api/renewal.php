<?php

use App\Http\Controllers\RenewalController;
use Illuminate\Support\Facades\Route;

Route::prefix('renewals')->group(function () {
    Route::get('/', [RenewalController::class, 'index'])->name('renewals.index');
    Route::post('/renew', [RenewalController::class, 'renew'])->name('renewals.renew');
});
