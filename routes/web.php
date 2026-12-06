<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePasswordController;
use App\Http\Controllers\SchemeController;
use App\Http\Controllers\StaffSchemeController;
use App\MoonShine\Authentication\AdminMiddleware;
use App\MoonShine\Controllers\InventoryController;
use App\MoonShine\Controllers\OrderStatusController;
use App\MoonShine\Controllers\UserBlockController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AppController::class, 'homePage'])->name('home');
Route::get('catalog/frames', [CatalogController::class, 'indexFrames'])->name('catalog.frames');
Route::get('catalog/builds', [CatalogController::class, 'indexBuilds'])->name('catalog.builds.index');
Route::get('catalog/builds/{build}', [CatalogController::class, 'showBuild'])->whereNumber('build')->name('catalog.builds.show');
Route::middleware('auth')->controller(CatalogController::class)->group(function () {
    Route::get('catalog/builds/{build}/copy', 'prepareBuildCopy')->whereNumber('build')->name('catalog.builds.prepare-copy');
    Route::post('catalog/builds/{build}/copy', 'copyBuild')->whereNumber('build')->name('catalog.builds.copy');
});

// ------- CHATS

Route::middleware('auth')->prefix('chats')->name('chats.')->controller(ChatController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'createTicket')->name('create');
    Route::get('updates', 'updates')->middleware('throttle:chat-updates')->name('updates');
    Route::get('{chat}', 'show')->whereNumber('chat')->name('show');
    Route::get('{chat}/messages', 'messages')->whereNumber('chat')->name('messages');
    Route::post('{chat}/messages', 'store')->middleware('throttle:5,5')->whereNumber('chat')->name('store');
    Route::get('{chat}/messages/updates', 'messages')->whereNumber('chat')->middleware('throttle:chat-updates')->name('message-updates');
    Route::post('{chat}/assignment', 'claim')->whereNumber('chat')->name('claim');
    Route::delete('{chat}/assignment', 'release')->whereNumber('chat')->name('release');
});

// --- CONSTRUCTORR

Route::middleware('auth')->controller(SchemeController::class)->group(function () {
    Route::get('schemes', 'index')->name('schemes.index');
    Route::get('frames/{frame}/schemes', 'prepare')->name('schemes.prepare');
    Route::post('frames/{frame}/schemes', 'store')->name('schemes.store');
    Route::get('schemes/{scheme}', 'show')->name('schemes.show');
    Route::post('schemes/{scheme}/completion', 'complete')->name('schemes.complete');
    Route::delete('schemes/{scheme}/completion', 'reopen')->name('schemes.reopen');
    Route::delete('schemes/{scheme}', 'destroy')->name('schemes.destroy');
    Route::post('schemes/{scheme}/installations', 'addModule')->name('schemes.install');
    Route::delete('schemes/{scheme}/installations/{installation}', 'removeModule')->whereNumber('installation')->name('schemes.remove');
});

Route::middleware('auth')->prefix('staff/schemes')->name('staff.schemes.')->controller(StaffSchemeController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::patch('{scheme}', 'update')->name('update');
    Route::post('{scheme}/publication', 'publish')->name('publish');
    Route::delete('{scheme}/publication', 'unpublish')->name('unpublish');
});

Route::middleware(['auth', 'can:place-orders'])->name('orders.')->controller(OrderController::class)->group(function () {
    Route::get('schemes/{scheme}/order', 'create')->name('create');
    Route::post('schemes/{scheme}/order', 'store')->middleware('throttle:10,1')->name('store');
    Route::get('orders', 'index')->name('index');
    Route::get('orders/{order}', 'show')->name('show');
});

// -------- PROFILE

Route::middleware('auth')->controller(ProfileController::class)->group(function () {
    Route::get('profile', 'index')->name('profile.show');
    Route::put('profile', 'update')->middleware('throttle:1,5')->name('profile.update');
    Route::post('profile/avatar', 'updateAvatar')->name('profile.avatar.update');
});
Route::middleware('auth')->controller(ProfilePasswordController::class)->group(function () {
    Route::get('profile/password', 'edit')->name('profile.password.edit');
    Route::put('profile/password', 'update')->middleware('throttle:1,3')->name('profile.password.update');
});

// --------------- AUTH

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'index'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:5,10')->name('register.store');

    Route::get('login', [LoginController::class, 'index'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::controller(PasswordResetController::class)->name('password.')->group(function () {
        Route::get('forgot-password', 'create')->name('request');
        Route::post('forgot-password', 'sendLink')->middleware('throttle:6,1')->name('email');
        Route::get('reset-password/{token}', 'edit')->name('reset');
        Route::post('reset-password', 'update')->middleware('throttle:6,1')->name('update');
    });
});

Route::get('logout', [LoginController::class, 'logout'])->name('logout');

// --------------- MODULE PAGE

Route::get('modules/{module}', [CatalogController::class, 'show'])->name('modules.show');

// ADMIN PANEL some routes

Route::prefix(config('moonshine.prefix'))
    ->middleware(AdminMiddleware::class)
    ->name('moonshine.')
    ->group(function (): void {
        Route::post('orders/{order}/status/{status}', OrderStatusController::class)
            ->whereNumber('order')->name('orders.status');

        Route::post('users/{user}/blocked', UserBlockController::class)
            ->whereNumber('user')->name('users.blocked');

        Route::prefix('inventory')->name('inventory.')->controller(InventoryController::class)->group(function (): void {
            Route::post('modules', 'storeModule')->name('modules.store');
            Route::put('modules/{module}', 'updateModule')->whereNumber('module')->name('modules.update');
            Route::post('frames', 'storeFrame')->name('frames.store');
            Route::put('frames/{frame}', 'updateFrame')->whereNumber('frame')->name('frames.update');
        });
    });
