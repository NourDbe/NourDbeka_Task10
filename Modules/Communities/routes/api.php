<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\CommunitiesController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('communities', CommunitiesController::class)->names('communities');
});
