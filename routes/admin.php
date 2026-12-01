<?php

use App\MoonShine\Authentication\AdminMiddleware;

use App\MoonShine\Controllers\SchemeInstallationController;
use Illuminate\Support\Facades\Route;

Route::prefix(config('moonshine.prefix'))
    ->middleware(AdminMiddleware::class)
    ->post('/schemes/{scheme}/installations', SchemeInstallationController::class)
    ->whereNumber('scheme')
    ->name('moonshine.schemes.installations.store');
