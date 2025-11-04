<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;


// routes/api.php
use App\Http\Controllers\DriverLocationController;

// routes/api.php
// Use 'auth' which defaults to the 'web' guard when using session-based login.
Route::middleware('auth:web')->prefix('driver')->name('driver.api.')->group(function () {
    Route::post('/location', [DriverLocationController::class, 'update'])
         ->name('location.update');
});
