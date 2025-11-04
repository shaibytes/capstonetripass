<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\UserPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;


use App\Http\Controllers\Auth\DriverAuthController;
use App\Http\Controllers\Auth\PassengerAuthController;
use App\Http\Controllers\Auth\PassengerPasswordController;

use App\Http\Controllers\Auth\InspectorNotificationController;
use App\Http\Controllers\Auth\InspectorPasswordController;
use App\Http\Controllers\Auth\DriverPasswordController;


use Inertia\Inertia;

//Route::middleware('guest')->group(function () {
 //      ->name('register');

   // Route::post('register', [RegisteredUserController::class, 'store']);

  //  Route::get('login', [AuthenticatedSessionController::class, 'create'])
     //   ->name('login');

   // Route::post('login', [AuthenticatedSessionController::class, 'store']);

  //  Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
   //     ->name('password.request');

  //  Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
    //    ->name('password.email');

  //  Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
    //    ->name('password.reset');

  //  Route::post('reset-password', [NewPasswordController::class, 'store'])
    //    ->name('password.store');
//});

//Route::middleware('auth')->group(function () {
   // Route::get('verify-email', EmailVerificationPromptController::class)
    //    ->name('verification.notice');

   // Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
   //     ->middleware(['signed', 'throttle:6,1'])
    //    ->name('verification.verify');

    //Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
     //   ->middleware('throttle:6,1')
    //    ->name('verification.send');

    //Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
   //     ->name('password.confirm');

    //Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    //Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    //Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    //    ->name('logout');
//});


// ✅ This makes sure the session + CSRF middlewares are active.
Route::middleware('web')->group(function () {

Route::middleware('guest')->group(function () {
    
// Driver Login (Your preferred style)
    Route::get('driver/login', fn() => Inertia::render('Auth/DriverLogin'))->name('driver.login');
    Route::post('driver/login', [DriverAuthController::class, 'login']);

    // Driver Registration (Your preferred style)
    Route::get('driver/register', fn() => Inertia::render('Auth/DriverRegister'))->name('driver.register');
    Route::post('driver/register', [DriverAuthController::class, 'register']);

        // Passenger Auth
    Route::get('/passenger/register', fn() => Inertia::render('Auth/PassengerRegister'))->name('passenger.register');
    Route::post('/passenger/register', [PassengerAuthController::class, 'register']);
    Route::get('/passenger/login', fn() => Inertia::render('Auth/PassengerLogin'))->name('passenger.login');
    Route::post('/passenger/login', [PassengerAuthController::class, 'login']);


    // ADD / UNCOMMENT THESE PASSWORD RESET ROUTES
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');

});


// --- AUTHENTICATED ROUTES ---
// Only accessible to users who ARE logged in.
Route::middleware('auth')->group(function () {

    // Driver Logout
    Route::post('driver/logout', [DriverAuthController::class, 'destroy'])->name('driver.logout');
    Route::post('passenger/logout', [PassengerAuthController::class, 'destroy'])->name('passenger.logout');


   // This line should now work perfectly
Route::put('passenger/password', [PassengerPasswordController::class, 'update'])
     ->middleware(['auth'])
     ->name('passenger.password.update');


     Route::put('driver/password', [DriverPasswordController::class, 'update'])
     ->middleware(['auth'])
     ->name('driver.password.update');

     Route::put('inspector/password', [InspectorPasswordController::class, 'update'])
     ->middleware(['auth'])
     ->name('inspector.password.update');

});

});

