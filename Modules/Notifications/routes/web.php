<?php

use Illuminate\Support\Facades\Route;
use Modules\Notifications\Http\Controllers\Web\NotificationsController;

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationsController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/{notification}/read', [NotificationsController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::delete('/notifications/{notification}', [NotificationsController::class, 'destroy'])
        ->name('notifications.destroy');
});
