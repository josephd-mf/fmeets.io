<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\web\AssociationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Middleware\EnsureAdmin;


Route::get('/', function () {
    return view('welcome');
});

//Route::get('/users', [UserController::class, 'index']);
Route::post('/associations/test', [AssociationController::class, 'createTestAssociation'])
    ->middleware(['auth', EnsureAdmin::class]);

Route::get('/login', [SessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
