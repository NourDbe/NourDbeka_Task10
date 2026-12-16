<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\RegistrationsController;

Route::middleware('auth')->group(function () {
    Route::get('/registrations', [RegistrationsController::class, 'index'])
        ->name('registrations.index');
});
