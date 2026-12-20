<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OperationsController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/rooms', [RoomController::class, 'index']);
Route::get('/rooms/{idOrCode}', [RoomController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/requests', [OperationsController::class, 'storeRequest']);

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-2fa', [AuthController::class, 'verify2fa']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Protected routes (Sanctum token required)
Route::middleware('auth:sanctum')->group(function () {
    // Reservations
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::patch('/reservations/{id}', [ReservationController::class, 'updateStatus']);

    // Front Desk Operations (Admin / Owner)
    Route::get('/requests', [OperationsController::class, 'listRequests']);
    Route::patch('/requests/{id}', [OperationsController::class, 'updateRequest']);
    Route::get('/inventory', [OperationsController::class, 'listInventory']);
    Route::patch('/inventory/{id}', [OperationsController::class, 'updateInventory']);

    // Owner Portal
    Route::prefix('owner')->group(function () {
        Route::get('/analytics', [OwnerController::class, 'analytics']);
        Route::get('/staff', [OwnerController::class, 'listStaff']);
        Route::get('/logs', [OwnerController::class, 'listLogs']);
        Route::get('/expenses', [OwnerController::class, 'listExpenses']);
        Route::post('/expenses', [OwnerController::class, 'storeExpense']);
    });
});
