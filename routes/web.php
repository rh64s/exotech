<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\MoonShine\SchemeInstallationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePasswordController;
use App\Http\Controllers\SchemeController;
use App\Http\Controllers\WishlistController;
use App\MoonShine\Authentication\AdminMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', [AppController::class, 'homePage'])->name('home');
Route::get('/catalog/frames', [CatalogController::class, 'indexFrames'])->name('catalog.frames');

Route::domain(config('moonshine.domain'))
    ->prefix(config('moonshine.prefix'))
    ->middleware(AdminMiddleware::class)
    ->post('/schemes/{scheme}/installations', SchemeInstallationController::class)
    ->whereNumber('scheme')
    ->name('moonshine.schemes.installations.store');

// ------- CHATS

Route::middleware('auth')->prefix('chats')->name('chats.')->controller(ChatController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'createTicket')->name('create');
    Route::get('/updates', 'updates')->middleware('throttle:chat-updates')->name('updates');
    Route::get('/{chat}', 'show')->whereNumber('chat')->name('show');
    Route::get('/{chat}/messages', 'messages')->whereNumber('chat')->name('messages');
    Route::post('/{chat}/messages', 'store')->middleware('throttle:3,5')->whereNumber('chat')->name('store');
    Route::get('/{chat}/messages/updates', 'messages')->whereNumber('chat')->middleware('throttle:chat-updates')->name('message-updates');
    Route::post('/{chat}/assignment', 'claim')->whereNumber('chat')->name('claim');
    Route::delete('/{chat}/assignment', 'release')->whereNumber('chat')->name('release');
});

// --- CONSTRUCTORR

Route::middleware('auth')->controller(SchemeController::class)->group(function () {
    Route::get('/schemes', 'index')->name('schemes.index');
    Route::post('/frames/{frame}/schemes', 'store')->name('schemes.store');
    Route::get('/schemes/{scheme}', 'show')->name('schemes.show');
    Route::delete('/schemes/{scheme}', 'destroy')->name('schemes.destroy');
    Route::post('/schemes/{scheme}/installations', 'addModule')->name('schemes.install');
    Route::delete('/schemes/{scheme}/installations/{installation}', 'removeModule')->whereNumber('installation')->name('schemes.remove');
});

// -------- PROFILE

Route::middleware('auth')->controller(ProfileController::class)->group(function () {
    Route::get('/profile', 'index')->name('profile.show');
    Route::put('/profile', 'update')->middleware('throttle:1,5')->name('profile.update');
    Route::post('/profile/avatar', 'updateAvatar')->name('profile.avatar.update');
});
Route::middleware('auth')->controller(ProfilePasswordController::class)->group(function () {
    Route::get('/profile/password', 'edit')->name('profile.password.edit');
    Route::put('/profile/password', 'update')->middleware('throttle:1,3')->name('profile.password.update');
});

// --------------- AUTH

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,10')->name('register.store');

    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

// --------------- MODULE PAGE

Route::get('/modules/{module}', [CatalogController::class, 'show'])->name('modules.show');
Route::middleware('auth')->controller(WishlistController::class)->group(function () {
    Route::put('/wishlist/{module}', 'store')->middleware('throttle:60,2')->name('wishlist.store');
    Route::delete('/wishlist/{module}', 'destroy')->name('wishlist.destroy');
});
