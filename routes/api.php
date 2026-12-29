<?php

/**
 * routes/api.php
 * --------------------------------------------------------------------------
 * Defines all REST API endpoints for Sea Breeze Resort Management System.
 * - Public routes: Rooms, Services (list, single & batch reserve), Room Reservations, Requests, Reviews
 * - Auth routes: Register, Login, 2FA, Password Reset (rate-limited), Google OAuth
 * - Protected routes (Sanctum): Profile OTP/Avatar, Reservations, Operations, Owner Portal
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OperationsController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public routes (no authentication required)
Route::get('/rooms', [RoomController::class, 'index']);
Route::get('/rooms/{idOrCode}', [RoomController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);
Route::post('/services/reserve-batch', [ServiceController::class, 'reserveBatch']); // Reserve multiple services at once (Menu Book)
Route::post('/services/{id}/reserve', [ServiceController::class, 'reserve']); // Reserve single service quantity & decrement stock
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/requests', [OperationsController::class, 'storeRequest']);

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-2fa', [AuthController::class, 'verify2fa']);

    // Rate-limited password reset endpoints (max 5 requests/minute per IP)
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1');

    // Authenticated session actions
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Protected routes (Sanctum Bearer token required)
Route::middleware('auth:sanctum')->group(function () {
    // Profile (Avatar, Phone OTP & Email OTP)
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/phone/send-otp', [ProfileController::class, 'sendPhoneOtp']);
    Route::post('/profile/phone/verify-otp', [ProfileController::class, 'verifyPhoneOtp']);
    Route::post('/profile/send-email-otp', [ProfileController::class, 'sendEmailOtp']);
    Route::post('/profile/verify-email-otp', [ProfileController::class, 'verifyEmailOtp']);

    // Reservations (list & Admin/Owner status updates)
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::patch('/reservations/{id}', [ReservationController::class, 'updateStatus']);

    // Front Desk Operations (Admin / Owner)
    Route::get('/requests', [OperationsController::class, 'listRequests']);
    Route::patch('/requests/{id}', [OperationsController::class, 'updateRequest']);
    Route::get('/inventory', [OperationsController::class, 'listInventory']);
    Route::patch('/inventory/{id}', [OperationsController::class, 'updateInventory']);

    // Owner Portal (Analytics, Staff, Audit Logs & Expenses)
    Route::prefix('owner')->group(function () {
        Route::get('/analytics', [OwnerController::class, 'analytics']);
        Route::get('/staff', [OwnerController::class, 'listStaff']);
        Route::get('/logs', [OwnerController::class, 'listLogs']);
        Route::get('/expenses', [OwnerController::class, 'listExpenses']);
        Route::post('/expenses', [OwnerController::class, 'storeExpense']);
    });
});

// Guest Reviews (Public read; Sanctum-protected create, update & delete)
Route::get('/reviews', [ReviewController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::patch('/reviews/{id}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
});

// Google OAuth routes
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);
