<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\EventsController;

// Public event pages
Route::get('/events', [EventsController::class, 'index'])
    ->name('events.index');

// Organizer actions: static routes before dynamic routes
Route::middleware('auth')->group(function () {
    Route::get('/events/create', [EventsController::class, 'create'])
        ->name('events.create');

    Route::post('/events', [EventsController::class, 'store'])
        ->name('events.store');
});

// Dynamic event pages
Route::get('/events/{event}', [EventsController::class, 'show'])
    ->name('events.show');

Route::middleware('auth')->group(function () {
    Route::get('/events/{event}/edit', [EventsController::class, 'edit'])
        ->name('events.edit');

    Route::put('/events/{event}', [EventsController::class, 'update'])
        ->name('events.update');

    Route::patch('/events/{event}', [EventsController::class, 'update']);

    Route::delete('/events/{event}', [EventsController::class, 'destroy'])
        ->name('events.destroy');
});