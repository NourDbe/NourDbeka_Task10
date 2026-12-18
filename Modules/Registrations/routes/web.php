<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\RegistrationsController;

Route::middleware('auth')->group(function () {
    Route::get('/registrations', [RegistrationsController::class, 'index'])
        ->name('registrations.index');

    Route::get('/events/{event}/attendees', [RegistrationsController::class, 'attendees'])
        ->name('registrations.attendees');

    Route::post('/registrations/{registration}/check-in', [RegistrationsController::class, 'checkIn'])
        ->name('registrations.check-in');
});
