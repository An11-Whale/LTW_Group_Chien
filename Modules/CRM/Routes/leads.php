<?php

use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\LeadAiScoreController;
use Modules\CRM\Http\Controllers\LeadController;

Route::middleware(['auth', 'can:access CRM'])
    ->prefix('modules/crm')
    ->name('modules.crm.')
    ->group(function () {
        Route::get('/leads', [LeadController::class, 'index'])
            ->name('leads.index');
        Route::post('/leads', [LeadController::class, 'store'])
            ->name('leads.store');
        Route::post('/leads/import', [LeadController::class, 'import'])
            ->name('leads.import');

        Route::get('/leads/{lead}', [LeadController::class, 'show'])
            ->whereNumber('lead')
            ->name('leads.show');
        Route::post('/leads/{lead}/qualify', [LeadController::class, 'qualify'])
            ->whereNumber('lead')
            ->name('leads.qualify');
        Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])
            ->whereNumber('lead')
            ->name('leads.convert');

        Route::post('/leads/{lead}/ai-score', [LeadAiScoreController::class, 'score'])
            ->whereNumber('lead')
            ->name('ai.score');
        Route::post('/ai-predictions/{prediction}/decide', [LeadAiScoreController::class, 'decide'])
            ->whereNumber('prediction')
            ->name('ai.decide');
    });
