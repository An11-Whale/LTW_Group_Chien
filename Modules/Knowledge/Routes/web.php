<?php

use App\Training\Routes as ExampleRoutes;
use Illuminate\Support\Facades\Route;
use Modules\Knowledge\Http\Controllers\ArticleController;
use Modules\Knowledge\Http\Controllers\AttachmentController;
use Modules\Knowledge\Http\Controllers\TopicController;

// Scanner lõi đã bọc web + module.active:Knowledge.
Route::middleware(['auth', 'can:access Knowledge', \Modules\Knowledge\Http\Middleware\PrivateKnowledge::class])
    ->prefix('modules/knowledge')
    ->name('modules.knowledge.')
    ->group(function (): void {
        Route::get('/', [ArticleController::class, 'index'])->name('index');
        Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('/attachments/versions/{version}', [AttachmentController::class, 'download'])
            ->where('version', '[1-9][0-9]{0,17}')->name('attachments.download');
        Route::post('/attachments/{attachment}/revoke', [AttachmentController::class, 'revoke'])
            ->where('attachment', '[1-9][0-9]{0,17}')->name('attachments.revoke');
        Route::post('/topics', [TopicController::class, 'store'])->name('topics.store');
        Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/articles/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->where('article', '[1-9][0-9]{0,17}')->name('articles.edit');
        Route::post('/articles/{article}/preview', [ArticleController::class, 'preview'])->where('article', '[1-9][0-9]{0,17}')->name('articles.editPreview');
        Route::post('/articles/{article}', [ArticleController::class, 'update'])->where('article', '[1-9][0-9]{0,17}')->name('articles.update');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/articles/{article}', [ArticleController::class, 'show'])
            ->where('article', '[1-9][0-9]{0,17}')->name('articles.show');
    });

ExampleRoutes::register('Knowledge', 'knowledge');
