<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscriptions\Http\Controllers\PlanController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/plans', [PlanController::class, 'store'])
        ->middleware('can:plans.create');

    Route::get('/plans', [PlanController::class, 'index'])
        ->middleware('can:plans.viewAny');

    Route::get('/plans/{id}', [PlanController::class, 'show'])
        ->whereNumber('id')
        ->middleware('can:plans.view');
});
