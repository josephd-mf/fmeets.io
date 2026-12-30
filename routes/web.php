<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\web\AssociationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\web\HomeController;
use App\Http\Controllers\web\DashboardController;
use App\Http\Controllers\web\AccountController;
use App\Http\Controllers\web\OrganisationDashboardController;
use App\Http\Controllers\web\EmbedController;
use App\Http\Middleware\EnsureAdmin;


Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/organisations/search', [HomeController::class, 'organisations'])->middleware('throttle:60,1')->name('organisations.search');
Route::get('/embed/organisations/{organisation}', [EmbedController::class, 'show'])->name('embed.organisations.show');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/password', [AccountController::class, 'changePassword'])->middleware('throttle:5,1')->name('account.password');
    Route::post('/account/email', [AccountController::class, 'requestEmail'])->middleware('throttle:5,1')->name('account.email.request');
    Route::get('/account/email/verify/{change}', [AccountController::class, 'verifyEmail'])->middleware(['signed', 'throttle:10,1'])->name('account.email.verify');
    Route::get('/dashboard/organisations/create', [OrganisationDashboardController::class, 'create'])->name('dashboard.organisations.create');
    Route::post('/dashboard/organisations', [OrganisationDashboardController::class, 'store'])->name('dashboard.organisations.store');
    Route::get('/dashboard/organisations/{organisation}', [OrganisationDashboardController::class, 'show'])->name('dashboard.organisations.show');
    Route::get('/dashboard/organisations/{organisation}/edit', [OrganisationDashboardController::class, 'edit'])->name('dashboard.organisations.edit');
    Route::patch('/dashboard/organisations/{organisation}', [OrganisationDashboardController::class, 'update'])->name('dashboard.organisations.update');
    Route::get('/dashboard/organisations/{organisation}/remove', [OrganisationDashboardController::class, 'confirmRemoval'])->name('dashboard.organisations.remove');
    Route::delete('/dashboard/organisations/{organisation}', [OrganisationDashboardController::class, 'destroy'])->name('dashboard.organisations.destroy');
    Route::post('/dashboard/organisations/{organisation}/association', [OrganisationDashboardController::class, 'association'])->middleware('throttle:10,1')->name('dashboard.organisations.association');
    Route::delete('/dashboard/organisations/{organisation}/channels/{channel}', [OrganisationDashboardController::class, 'unlinkChannel'])->whereNumber('channel')->name('dashboard.organisations.channels.unlink');
    Route::post('/dashboard/organisations/{organisation}/events', [OrganisationDashboardController::class, 'event'])->name('dashboard.organisations.events');
});

//Route::get('/users', [UserController::class, 'index']);
Route::post('/associations/test', [AssociationController::class, 'createTestAssociation'])
    ->middleware(['auth', EnsureAdmin::class]);

Route::get('/login', [SessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/register/email', [RegistrationController::class, 'socialEmail'])->name('registration.social-email');
    Route::post('/register/email', [RegistrationController::class, 'sendSocialEmail'])->middleware('throttle:5,1');
    Route::get('/register/verify/{registration}', [RegistrationController::class, 'verify'])
        ->middleware(['signed', 'throttle:10,1'])->name('registration.verify');
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', ['google'])->name('social.redirect');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->whereIn('provider', ['google'])->name('social.callback');
Route::get('/account/connections', [SocialAuthController::class, 'connections'])->middleware('auth')->name('connections');
Route::post('/account/connections/{provider}', [SocialAuthController::class, 'connect'])
    ->whereIn('provider', ['google'])->middleware(['auth', 'throttle:10,1'])->name('social.connect');
