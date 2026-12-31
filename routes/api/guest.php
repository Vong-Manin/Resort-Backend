<?php

/**
 * routes/api/guest.php
 * --------------------------------------------------------------------------
 * Authenticated Guest & User endpoints protected by Sanctum (`auth:sanctum`).
 * Includes Profile, Reservations, Reviews, Notifications, Wishlist, and Chat.
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Profile management (Update info, Avatar & rate-limited OTP verification)
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/phone/send-otp', [ProfileController::class, 'sendPhoneOtp'])
        ->middleware('throttle:5,1');
    Route::post('/profile/phone/verify-otp', [ProfileController::class, 'verifyPhoneOtp'])
        ->middleware('throttle:10,1');
    Route::post('/profile/send-email-otp', [ProfileController::class, 'sendEmailOtp'])
        ->middleware('throttle:5,1');
    Route::post('/profile/verify-email-otp', [ProfileController::class, 'verifyEmailOtp'])
        ->middleware('throttle:10,1');

    // Reservations (Guests see & cancel their own; Admin/Owner see all)
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);

    // Guest Reviews CRUD
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::patch('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    // Notifications feed (scoped to authenticated user)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::delete('/notifications', [NotificationController::class, 'clearAll']);

    // Saved Wishlist (rooms & services persisted in MySQL)
    Route::get('/wishlist', [WishlistController::class, 'index']);
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle']);

    // Real-time MySQL Chat (Guest <-> Front Desk / Owner)
    Route::get('/chat/conversations', [ChatController::class, 'conversations']);
    Route::get('/chat/messages/{guestId?}', [ChatController::class, 'messages']);
    Route::post('/chat/messages', [ChatController::class, 'send']);
});
