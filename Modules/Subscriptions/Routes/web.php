<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Subscriptions\Http\Controllers\ApprovalController;

// Keep the existing module landing route.
Route::redirect('/modules/subscriptions', '/modules/subscriptions/examples')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->name('modules.subscriptions.index');

// Approval routes.
Route::prefix('modules/subscriptions/plans/{plan}/versions/{version}')
    ->name('modules.subscriptions.plans.versions.')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->group(function (): void {

        Route::post('submit', [ApprovalController::class, 'submit'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('submit');

        Route::post('approve', [ApprovalController::class, 'approve'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('approve');

        Route::post('reject', [ApprovalController::class, 'reject'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('reject');

        Route::post('retire', [ApprovalController::class, 'retire'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('retire');
    });

// Keep the group's existing training routes.
ExampleRoutes::register('Subscriptions', 'subscriptions');
