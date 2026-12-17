<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\EventsController;
use App\Http\Controllers\Auth\LoginController;

Route::resource('events', EventsController::class)->names('events');



Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
