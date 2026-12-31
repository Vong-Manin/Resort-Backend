<?php

/**
 * routes/api/admin.php
 * --------------------------------------------------------------------------
 * Front Desk & Admin Operations endpoints.
 * Protected at the route gate by BOTH auth:sanctum AND role:admin,owner.
 * Guests cannot reach these controllers at all (403 Forbidden at the route).
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\OperationsController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin,owner'])->group(function () {
    // Reservation status & payment updates
    Route::patch('/reservations/{id}', [ReservationController::class, 'updateStatus']);

    // Housekeeping: Confirm Dirty room is cleaned (Dirty -> Available)
    Route::patch('/rooms/{id}/clean', [RoomController::class, 'markCleaned']);

    // Guest service requests management
    Route::get('/requests', [OperationsController::class, 'listRequests']);
    Route::patch('/requests/{id}', [OperationsController::class, 'updateRequest']);

    // Resort inventory management
    Route::get('/inventory', [OperationsController::class, 'listInventory']);
    Route::patch('/inventory/{id}', [OperationsController::class, 'updateInventory']);
});
