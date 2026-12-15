<?php

use Illuminate\Support\Facades\Route;
use Modules\Notifications\Http\Controllers\NotificationsController;

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::get('notifications', [NotificationsController::class, 'index']);
    Route::patch('notifications/{notification}/read', [NotificationsController::class, 'markAsRead']);
    Route::delete('notifications/{notification}', [NotificationsController::class, 'destroy']);
});
