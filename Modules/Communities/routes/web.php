<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\CommunitiesController;
use Modules\Communities\Http\Controllers\MembershipsController;

Route::resource('communities', CommunitiesController::class)
    ->only(['index', 'show']);

Route::middleware('auth')->group(function () {
    Route::resource('communities', CommunitiesController::class)
        ->except(['index', 'show']);

    Route::post(
        'communities/{community}/join',
        [MembershipsController::class, 'join']
    )->name('communities.join');

    Route::delete(
        'communities/{community}/leave',
        [MembershipsController::class, 'leave']
    )->name('communities.leave');

    Route::patch(
        'communities/{community}/memberships/{membership}/approve',
        [MembershipsController::class, 'approve']
    )->name('communities.memberships.approve');

    Route::patch(
        'communities/{community}/memberships/{membership}/reject',
        [MembershipsController::class, 'reject']
    )->name('communities.memberships.reject');

    Route::patch(
        'communities/{community}/memberships/{membership}/ban',
        [MembershipsController::class, 'ban']
    )->name('communities.memberships.ban');
});
