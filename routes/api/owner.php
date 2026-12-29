<?php

/**
 * routes/api/owner.php
 * --------------------------------------------------------------------------
 * Property Owner Portal endpoints (/api/owner/*).
 * Protected at the route gate by BOTH auth:sanctum AND role:owner.
 * Only users with role === 'owner' can access these endpoints.
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\OwnerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:owner'])
    ->prefix('owner')
    ->group(function () {
        Route::get('/analytics', [OwnerController::class, 'analytics']);
        Route::get('/staff', [OwnerController::class, 'listStaff']);
        Route::get('/logs', [OwnerController::class, 'listLogs']);
        Route::get('/expenses', [OwnerController::class, 'listExpenses']);
        Route::post('/expenses', [OwnerController::class, 'storeExpense']);
    });
