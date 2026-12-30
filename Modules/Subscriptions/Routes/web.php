<?php
use Modules\Subscriptions\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;
use Modules\Subscriptions\Http\Controllers\PlanApprovalController;
use Modules\Subscriptions\Http\Controllers\PlanVersionController;
use Modules\Subscriptions\Http\Controllers\PlanPageController;

// Giữ nguyên route Examples của Leader.
Route::middleware(['auth', 'can:access Subscriptions'])
    ->prefix('modules/subscriptions')
    ->name('modules.subscriptions.')
    ->group(function (): void {
        Route::get('/', [PlanPageController::class, 'index'])
            ->middleware('can:subscriptions.plans.view')
            ->name('index');

        Route::get('/plans/create', [PlanPageController::class, 'create'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('plans.create');

        Route::get('/plans/{plan}', [PlanPageController::class, 'show'])
            ->whereNumber('plan')
            ->middleware('can:subscriptions.plans.view')
            ->name('plans.show');
    });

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
                Route::get('{plan}/versions', [PlanVersionController::class, 'index'])
            ->whereNumber('plan')
            ->middleware('can:subscriptions.plans.view')
            ->name('versions.index');

        Route::post('{plan}/versions', [PlanVersionController::class, 'store'])
            ->whereNumber('plan')
            ->middleware('can:subscriptions.plans.manage')
            ->name('versions.store');

        Route::patch('{plan}/versions/{version}', [PlanVersionController::class, 'update'])
            ->whereNumber(['plan', 'version'])
            ->middleware('can:subscriptions.plans.manage')
            ->name('versions.update');
                Route::patch('{id}', [PlanController::class, 'update'])
            ->whereNumber('id')
            ->middleware('can:subscriptions.plans.manage')
            ->name('update');

        Route::post('{id}/retire', [PlanController::class, 'retire'])
            ->whereNumber('id')
            ->middleware('can:subscriptions.plans.approve')
            ->name('retire');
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