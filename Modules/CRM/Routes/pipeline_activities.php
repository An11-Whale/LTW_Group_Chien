<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\ActivityController;
use Modules\CRM\Http\Controllers\PipelineController;

/*
|--------------------------------------------------------------------------
| CRM Routes — Pipeline Cơ hội (CRM-MF-03) & Hoạt động Chăm sóc (CRM-MF-04)
|--------------------------------------------------------------------------
| Scanner lõi (App\Providers\ModuleServiceProvider) đã bọc middleware:
| ['web', 'module.active:CRM']. Nhóm dưới bổ sung ['auth', 'can:access CRM'].
| Tách riêng tệp route nhằm hạn chế xung đột merge với TV1 và TV2.
*/
Route::middleware(['auth', 'can:access CRM'])
    ->prefix('modules/crm')
    ->name('modules.crm.')
    ->group(function (): void {
        // CRM-MF-03: Quản lý pipeline và giai đoạn cơ hội
        Route::get('/opportunities', [PipelineController::class, 'index'])
            ->name('opportunities.index');
        Route::patch('/opportunities/{opportunity}/stage', [PipelineController::class, 'updateStage'])
            ->whereNumber('opportunity')
            ->name('opportunities.stage');
        Route::post('/opportunities/{opportunity}/reopen', [PipelineController::class, 'reopen'])
            ->whereNumber('opportunity')
            ->name('opportunities.reopen');

        // CRM-MF-04: Lập và hoàn thành hoạt động chăm sóc
        Route::get('/activities', [ActivityController::class, 'index'])
            ->name('activities.index');
        Route::post('/activities', [ActivityController::class, 'store'])
            ->name('activities.store');
        Route::post('/activities/{activity}/complete', [ActivityController::class, 'complete'])
            ->whereNumber('activity')
            ->name('activities.complete');
        Route::post('/activities/{activity}/delegate', [ActivityController::class, 'delegate'])
            ->whereNumber('activity')
            ->name('activities.delegate');
    });
