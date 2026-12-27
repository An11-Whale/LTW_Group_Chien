<?php

use Illuminate\Support\Facades\Route;
use Modules\Sign\Http\Controllers\DocumentController;
use Modules\Sign\Http\Controllers\InvitationController;
use Modules\Sign\Http\Controllers\SignDecisionController;
use Modules\Sign\Http\Controllers\SignWorkflowController;

// TV1: MF-01 & MF-02
Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{id}', [DocumentController::class, 'show'])->whereNumber('id')->name('documents.show');
Route::put('/documents/{id}/route', [DocumentController::class, 'updateRoute'])->whereNumber('id')->name('documents.route.update');
Route::post('/documents/{id}/publish', [DocumentController::class, 'publish'])->whereNumber('id')->name('documents.publish');
Route::post('/documents/{id}/invitations', [InvitationController::class, 'store'])->whereNumber('id')->name('invitations.store');
Route::post('/invitations/verify', [InvitationController::class, 'verify'])->name('invitations.verify');

// TV2: MF-03
Route::get('/signing/pending', [SignDecisionController::class, 'pending'])->name('signing.pending');
Route::get('/documents/{id}/signing-view', [SignDecisionController::class, 'signingView'])->whereNumber('id')->name('documents.signing-view');
Route::post('/documents/{id}/sign', [SignDecisionController::class, 'sign'])->whereNumber('id')->name('documents.sign');
Route::post('/documents/{id}/reject', [SignDecisionController::class, 'reject'])->whereNumber('id')->name('documents.reject');
Route::get('/documents/{id}/decisions', [SignDecisionController::class, 'decisions'])->whereNumber('id')->name('documents.decisions');

// TV3: MF-04 & MF-05
Route::get('/documents/{id}/workflow', [SignWorkflowController::class, 'show'])->whereNumber('id')->name('documents.workflow');
Route::post('/documents/{id}/workflow/advance', [SignWorkflowController::class, 'advance'])->whereNumber('id')->name('documents.workflow.advance');
Route::post('/documents/{id}/complete', [SignWorkflowController::class, 'complete'])->whereNumber('id')->name('documents.complete');
Route::post('/documents/{id}/expire', [SignWorkflowController::class, 'expire'])->whereNumber('id')->name('documents.expire');
Route::post('/documents/{id}/revoke', [SignWorkflowController::class, 'revoke'])->whereNumber('id')->name('documents.revoke');
Route::get('/documents/{id}/evidence', [SignWorkflowController::class, 'evidence'])->whereNumber('id')->name('documents.evidence');
Route::get('/documents/{id}/result', [SignWorkflowController::class, 'result'])->whereNumber('id')->name('documents.result');
