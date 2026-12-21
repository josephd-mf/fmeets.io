<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrganisationController;
use App\Http\Controllers\Api\OrganisationChannelController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\UserController;

Route::prefix('v1')->group(function () {
    Route::apiResource('organisations', OrganisationController::class);
    Route::apiResource('events', EventController::class);
    Route::apiResource('users', UserController::class);
    Route::post('organisation-channels/redeem', [OrganisationChannelController::class, 'redeemAssociation']);
});