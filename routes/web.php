<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\web\AssociationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\web\HomeController;
use App\Http\Middleware\EnsureAdmin;


Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/organisations/search', [HomeController::class, 'organisations'])->middleware('throttle:60,1')->name('organisations.search');

//Route::get('/users', [UserController::class, 'index']);
Route::post('/associations/test', [AssociationController::class, 'createTestAssociation'])
    ->middleware(['auth', EnsureAdmin::class]);

Route::get('/login', [SessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
