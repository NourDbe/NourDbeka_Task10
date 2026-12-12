<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\CommunitiesController;

Route::resource('communities', CommunitiesController::class)
    ->only(['index', 'show']);

Route::middleware('auth')->group(function () {
    Route::resource('communities', CommunitiesController::class)
        ->except(['index', 'show']);
});
