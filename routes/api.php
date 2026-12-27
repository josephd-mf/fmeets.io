<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrganisationController;
use App\Http\Controllers\Api\OrganisationChannelController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\EnsureAdmin;

Route::prefix('v1')->middleware(['auth:api', EnsureAdmin::class])->group(function () {
    Route::apiResource('organisations', OrganisationController::class);
    Route::get('events/recent', [EventController::class, 'recent'])->name('events.recent');
    Route::get('events/clash', [EventController::class, 'clash'])->name('events.clash');
    Route::apiResource('events', EventController::class);
    Route::apiResource('users', UserController::class);
    Route::post('organisation-channels/redeem', [OrganisationChannelController::class, 'redeemAssociation']);
    Route::post('organisation-channels/unlink', [OrganisationChannelController::class, 'unlinkAssociation']);
});