<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrganisationController;
use App\Http\Controllers\Api\OrganisationChannelController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\UserController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::prefix('v1')->group(function () {
    Route::apiResource('organisations', OrganisationController::class);
    Route::get('events/recent', [EventController::class, 'recent'])->name('events.recent');
    Route::get('events/clash', [EventController::class, 'clash'])->name('events.clash');
    Route::apiResource('events', EventController::class)->except('store');
    Route::post('events', [EventController::class, 'store'])
        ->name('events.store')
        ->middleware(EnsureFrontendRequestsAreStateful::class);
    Route::apiResource('users', UserController::class);
    Route::post('organisation-channels/redeem', [OrganisationChannelController::class, 'redeemAssociation']);
});