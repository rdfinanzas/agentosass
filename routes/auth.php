<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SocialAuthController;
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

        // Registration page (simple - email/password only)
        Route::get('/register', [AuthController::class, 'showRegistrationForm'])
            ->name('auth.register');

        // Simple registration process (email/password -> redirects to complete)
        Route::post('/register/simple', [AuthController::class, 'registerSimple'])
            ->name('auth.register.simple');

        // Complete registration page
        Route::get('/register/complete', [AuthController::class, 'showCompleteRegistrationForm'])
            ->name('auth.register.complete');

        // Complete registration process
        Route::post('/register/complete', [AuthController::class, 'registerComplete'])
            ->name('auth.register.complete.post');

        // Legacy registration route (redirects to new flow)
        Route::get('/register/vendor', function() {
            return redirect()->route('auth.register');
        })->name('auth.register.vendor');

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

// Social Login Routes (outside auth prefix for OAuth providers)
Route::group([
    'middleware' => ['guest'],
], function () {
    Route::get('login/google', [SocialAuthController::class, 'redirectToGoogle'])
        ->name('login.google');

    Route::get('login/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])
        ->name('login.google.callback');

    Route::get('login/facebook', [SocialAuthController::class, 'redirectToFacebook'])
        ->name('login.facebook');

    Route::get('login/facebook/callback', [SocialAuthController::class, 'handleFacebookCallback'])
        ->name('login.facebook.callback');
});
