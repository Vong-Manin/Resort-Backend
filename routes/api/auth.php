<?php

/**
 * routes/api/auth.php
 * --------------------------------------------------------------------------
 * Authentication & Session API endpoints (/api/auth/*).
 * - Rate-limited public auth endpoints (Register, Login, 2FA, Password Reset)
 * - Google OAuth redirect & callback
 * - Authenticated session endpoints (Me, Logout) protected by auth:sanctum
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // Public authentication endpoints with brute-force rate limiting
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');
    Route::post('/verify-2fa', [AuthController::class, 'verify2fa'])
        ->middleware('throttle:5,1');

    // Password reset endpoints (max 5 requests/minute per IP)
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1');

    // Google OAuth endpoints
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);

    // Authenticated session actions (Sanctum Bearer token required)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
