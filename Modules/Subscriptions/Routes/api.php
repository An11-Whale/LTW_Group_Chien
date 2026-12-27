<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscriptions\Http\Controllers\PlanController;

Route::middleware([
    'auth:sanctum',
    'can:access Subscriptions',
])->group(function (): void {
    Route::post('/plans', [PlanController::class, 'store'])
        ->middleware('can:subscriptions.plans.manage');

    Route::get('/plans', [PlanController::class, 'index'])
        ->middleware('can:subscriptions.plans.view');

    Route::get('/plans/{id}', [PlanController::class, 'show'])
        ->whereNumber('id')
        ->middleware('can:subscriptions.plans.view');
});
