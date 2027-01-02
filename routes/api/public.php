<?php

/**
 * routes/api/public.php
 * --------------------------------------------------------------------------
 * Public REST API endpoints (No authentication required).
 * - Catalog browsing: Rooms, Services, Packages, Guest Reviews
 * - Public submissions: Room reservations, Service reservations, Guest requests
 * --------------------------------------------------------------------------
 */

use App\Http\Controllers\Api\OperationsController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

// Public catalog reads
Route::get('/rooms', [RoomController::class, 'index']);
Route::get('/rooms/{idOrCode}', [RoomController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/packages', [PackageController::class, 'index']);
Route::get('/reviews', [ReviewController::class, 'index']);

// Public booking & inquiry endpoints
Route::post('/services/reserve-batch', [ServiceController::class, 'reserveBatch']);
Route::post('/services/{id}/reserve', [ServiceController::class, 'reserve']);
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/requests', [OperationsController::class, 'storeRequest']);
