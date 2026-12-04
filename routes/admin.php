<?php

use App\MoonShine\Authentication\AdminMiddleware;
use App\MoonShine\Controllers\InventoryController;
use App\MoonShine\Controllers\OrderStatusController;
use App\MoonShine\Controllers\UserBlockController;
use Illuminate\Support\Facades\Route;

Route::prefix(config('moonshine.prefix'))
    ->middleware(AdminMiddleware::class)
    ->name('moonshine.')
    ->group(function (): void {
        Route::post('/orders/{order}/status/{status}', OrderStatusController::class)
            ->whereNumber('order')->name('orders.status');

        Route::post('/users/{user}/blocked', UserBlockController::class)
            ->whereNumber('user')->name('users.blocked');

        Route::prefix('inventory')->name('inventory.')->controller(InventoryController::class)->group(function (): void {
            Route::post('/modules', 'storeModule')->name('modules.store');
            Route::put('/modules/{module}', 'updateModule')->whereNumber('module')->name('modules.update');
            Route::post('/frames', 'storeFrame')->name('frames.store');
            Route::put('/frames/{frame}', 'updateFrame')->whereNumber('frame')->name('frames.update');
        });
    });
