<?php

/**
 * routes/api/guest.php
 * --------------------------------------------------------------------------
 * Authenticated Guest & User endpoints.
 * All routes here require a valid Sanctum Bearer token (auth:sanctum).
 * - Profile management (Avatar upload, Phone OTP, Email OTP)
 * - Reservations list (scoped to current guest in ReservationController)
 * - Guest Reviews (Create, Update, Delete — ownership checked in ReviewController)
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Profile management (Avatar & rate-limited OTP verification)
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/phone/send-otp', [ProfileController::class, 'sendPhoneOtp'])
        ->middleware('throttle:5,1');
    Route::post('/profile/phone/verify-otp', [ProfileController::class, 'verifyPhoneOtp'])
        ->middleware('throttle:10,1');
    Route::post('/profile/send-email-otp', [ProfileController::class, 'sendEmailOtp'])
        ->middleware('throttle:5,1');
    Route::post('/profile/verify-email-otp', [ProfileController::class, 'verifyEmailOtp'])
        ->middleware('throttle:10,1');

    // Reservations list (Guests see their own; Admin/Owner see all)
    Route::get('/reservations', [ReservationController::class, 'index']);

    // Guest Reviews CRUD
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::patch('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
});
