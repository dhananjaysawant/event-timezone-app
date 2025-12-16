<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;


// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/detect-region', [AuthController::class, 'detectRegion']);
Route::get('/regions', [EventController::class, 'regions']);
Route::get('/categories', [EventController::class, 'categories']);
Route::get('/events', [EventController::class, 'index']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    
    // Events routes
    Route::apiResource('events', EventController::class)->except(['index']);
    Route::get('/my-events', [EventController::class, 'myEvents']);
    Route::get('/user-events/{user}', [EventController::class, 'userEvents']);
});