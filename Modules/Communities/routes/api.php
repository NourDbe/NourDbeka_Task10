<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\Api\CommunitiesController;

Route::prefix('v1')->group(function () {
    Route::get('communities', [CommunitiesController::class, 'index'])
        ->name('communities.index');

    Route::get('communities/{community}', [CommunitiesController::class, 'show'])
        ->name('communities.show');
});
