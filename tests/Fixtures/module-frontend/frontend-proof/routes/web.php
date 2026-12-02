<?php

use Illuminate\Support\Facades\Route;
use Insite\Modules\FrontendProof\Http\Controllers\ProofController;

Route::middleware(['web', 'insite-module:frontend-proof', 'auth', 'permission:access_portal', 'permission:frontend-proof.view'])
    ->get('/portal/modules/frontend-proof', [ProofController::class, 'index'])
    ->name('frontend-proof.index');

Route::middleware(['web', 'insite-module:frontend-proof', 'auth', 'permission:view_admin', 'permission:frontend-proof.manage'])
    ->get('/admin/modules/frontend-proof', [ProofController::class, 'admin'])
    ->name('frontend-proof.admin');
