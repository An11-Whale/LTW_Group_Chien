<?php
use Modules\Subscriptions\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Subscriptions\Http\Controllers\PlanApprovalController;

// Giữ nguyên route Examples của Leader.
Route::redirect('/modules/subscriptions', '/modules/subscriptions/examples')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->name('modules.subscriptions.index');

ExampleRoutes::register('Subscriptions', 'subscriptions');

// Approval API.
// web và module.active:Subscriptions được ModuleServiceProvider
// của ứng dụng tự động áp dụng.
Route::prefix('modules/subscriptions/api/plans')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->name('modules.subscriptions.api.plans.')
    ->group(function (): void {
                // Plan API (Member 1).
        Route::get('/', [PlanController::class, 'index'])
            ->middleware('can:subscriptions.plans.view')
            ->name('index');

        Route::post('/', [PlanController::class, 'store'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('store');

        Route::get('{id}', [PlanController::class, 'show'])
            ->whereNumber('id')
            ->middleware('can:subscriptions.plans.view')
            ->name('show');
        // Submit: cần quyền quản lý Plan.
        Route::post(
            '{plan}/versions/{version}/submit',
            [PlanApprovalController::class, 'submit']
        )
            ->middleware('can:subscriptions.plans.manage')
            ->name('versions.submit');

        // Approve: cần quyền phê duyệt.
        Route::post(
            '{plan}/versions/{version}/approve',
            [PlanApprovalController::class, 'approve']
        )
            ->middleware('can:subscriptions.plans.approve')
            ->name('versions.approve');

        // Reject: cần quyền phê duyệt.
        Route::post(
            '{plan}/versions/{version}/reject',
            [PlanApprovalController::class, 'reject']
        )
            ->middleware('can:subscriptions.plans.approve')
            ->name('versions.reject');

        // Publish: cần quyền phê duyệt.
        Route::post(
            '{plan}/versions/{version}/publish',
            [PlanApprovalController::class, 'publish']
        )
            ->middleware('can:subscriptions.plans.approve')
            ->name('versions.publish');
    });