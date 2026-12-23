<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrganisationController;
use App\Http\Controllers\Api\OrganisationChannelController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\UserController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::prefix('v1')->group(function () {
    Route::apiResource('organisations', OrganisationController::class);
    Route::apiResource('events', EventController::class)->except('store');
    Route::post('events', [EventController::class, 'store'])
        ->name('events.store')
        ->middleware(EnsureFrontendRequestsAreStateful::class);
    Route::apiResource('users', UserController::class);
    Route::post('organisation-channels/redeem', [OrganisationChannelController::class, 'redeemAssociation']);
});