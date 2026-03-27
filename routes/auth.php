<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::group([
    'prefix' => 'auth',
], function () {
    // Guest routes
    Route::group([
        'middleware' => ['guest'],
    ], function () {
        // Login page
        Route::get('/login', [AuthController::class, 'showLoginForm'])
            ->name('auth.login');

        // Login process
        Route::post('/login', [AuthController::class, 'login'])
            ->name('auth.login.process');

        // Registration page
        Route::get('/register/vendor', [AuthController::class, 'showRegistrationForm'])
            ->name('auth.register');

        // Registration process
        Route::post('/register/vendor', [AuthController::class, 'register'])
            ->name('auth.register.process');

        // Forgot password page
        Route::get('/forgot-password', [AuthController::class, 'showLinkRequestForm'])
            ->name('auth.password.request');

        // Send password reset link
        Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])
            ->name('auth.password.request.process');

        // Reset password form
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])
            ->name('auth.password.reset');

        // Process password reset
        Route::post('/reset-password', [AuthController::class, 'reset'])
            ->name('auth.password.reset.process');
    });

    // Authenticated routes
    Route::group([
        'middleware' => ['auth'],
    ], function () {
        // Logout
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('auth.logout');

        // Update password (authenticated user)
        Route::post('/update-password', [AuthController::class, 'updatePassword'])
            ->name('auth.password.update.process');
    });
});
