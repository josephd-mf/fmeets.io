<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\web\AssociationController;


Route::get('/', function () {
    return view('welcome');
});

//Route::get('/users', [UserController::class, 'index']);
Route::get('/associations/test', [AssociationController::class, 'createTestAssociation']);
