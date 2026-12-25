<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Subscriptions\Http\Controllers\PlanApprovalController;

// Keep the existing module landing route.
Route::redirect('/modules/subscriptions', '/modules/subscriptions/examples')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->name('modules.subscriptions.index');

// Approval routes.
Route::prefix('modules/subscriptions/plans/{plan}/versions/{version}')
    ->name('modules.subscriptions.plans.versions.')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->group(function (): void {

        // Submit requires plan management permission.
        Route::post('submit', [PlanApprovalController::class, 'submit'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('submit');

        // Approval decisions require approval permission.
        Route::post('approve', [PlanApprovalController::class, 'approve'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('approve');

        Route::post('reject', [PlanApprovalController::class, 'reject'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('reject');

        // Reopen a rejected version for editing.
        Route::post('revise', [PlanApprovalController::class, 'revise'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('revise');

        // Publish an approved version.
        Route::post('publish', [PlanApprovalController::class, 'publish'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('publish');

        // Retire a non-active published version.
        Route::post('retire', [PlanApprovalController::class, 'retire'])
            ->middleware('can:subscriptions.plans.approve')
            ->name('retire');
    });

// Keep the group's existing training routes.
ExampleRoutes::register('Subscriptions', 'subscriptions');