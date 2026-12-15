<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\Api\EventsController;

Route::prefix('v1')->group(function () {

    // Public endpoints
    Route::get('events', [EventsController::class, 'index']);
    Route::get('events/{event}', [EventsController::class, 'show']);

    // Authenticated endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('events', [EventsController::class, 'store']);
        Route::put('events/{event}', [EventsController::class, 'update']);
        Route::patch('events/{event}', [EventsController::class, 'update']);
        Route::delete('events/{event}', [EventsController::class, 'destroy']);
    });
});
