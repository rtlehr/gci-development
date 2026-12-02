<?php

use Illuminate\Support\Facades\Route;
use Insite\Modules\HelloWorld\Http\Controllers\ModuleController;

Route::middleware(['web', 'insite-module:hello-world', 'auth', 'permission:access_portal', 'permission:hello-world.view'])
    ->get('/portal/modules/hello-world', [ModuleController::class, 'index'])
    ->name('hello-world.index');

Route::middleware(['web', 'insite-module:hello-world', 'auth', 'permission:view_admin', 'permission:hello-world.manage'])
    ->group(function (): void {
        Route::get('/admin/modules/hello-world', [ModuleController::class, 'settings'])->name('hello-world.settings');
        Route::put('/admin/modules/hello-world', [ModuleController::class, 'update'])->name('hello-world.update');
    });
