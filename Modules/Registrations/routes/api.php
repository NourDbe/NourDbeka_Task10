<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\Api\RegistrationsController;

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::get('my/registrations', [RegistrationsController::class, 'index']);

    Route::post(
        'events/{event}/registrations',
        [RegistrationsController::class, 'store']
    )->middleware('throttle:event-registration');

    Route::delete(
        'registrations/{registration}',
        [RegistrationsController::class, 'destroy']
    );
});