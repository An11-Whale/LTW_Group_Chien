<?php
use Illuminate\Support\Facades\Route;
use Modules\AI\Http\Controllers\{CollectionController, ChatController, GraphController, SettingsController, ReaderController};

Route::prefix('modules/ai')->name('ai.')->middleware(['auth', 'can:access AI'])->group(function () {
    Route::get('/', [CollectionController::class, 'index'])->name('index');
    Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');
    Route::get('/collections/{collection}/tree', [CollectionController::class, 'tree'])->name('collections.tree');
    Route::post('/collections/{collection}/members', [CollectionController::class, 'share'])->name('collections.share');
    Route::post('/collections/{collection}/documents', [CollectionController::class, 'upload'])->name('documents.upload');
    Route::post('/documents/{document}/reindex', [CollectionController::class, 'reindex'])->name('documents.reindex');
    Route::delete('/documents/{document}', [CollectionController::class, 'destroy'])->name('documents.destroy');
    Route::post('/versions/{version}/retry', [CollectionController::class, 'retry'])->name('versions.retry');
    Route::get('/versions/{version}/download', [CollectionController::class, 'download'])->name('versions.download');
    Route::get('/versions/{version}/read', [ReaderController::class, 'show'])->name('reader');
    Route::post('/versions/{version}/markdown/retry', [ReaderController::class, 'retry'])->name('markdown.retry');
    Route::get('/versions/{version}/markdown/download', [ReaderController::class, 'download'])->name('markdown.download');
    Route::get('/versions/{version}/pdf', [ReaderController::class, 'pdf'])->name('pdf.preview');
    Route::get('/sources/{chunk}', [CollectionController::class, 'source'])->name('sources.show');
    Route::get('/collections/{collection}/chat', [ChatController::class, 'index'])->name('chat');
    Route::post('/collections/{collection}/chat', [ChatController::class, 'ask'])->middleware('throttle:20,1')->name('chat.ask');
    Route::get('/collections/{collection}/graph', [GraphController::class, 'index'])->name('graph');
    Route::get('/collections/{collection}/graph/data', [GraphController::class, 'data'])->name('graph.data');
    Route::post('/collections/{collection}/graph/edges', [GraphController::class, 'store'])->name('graph.edges.store');
    Route::patch('/graph/edges/{edge}', [GraphController::class, 'review'])->name('graph.edges.review');
    Route::middleware('super-admin')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/health', [SettingsController::class, 'health'])->name('settings.health');
    });
});

// Vùng thực hành riêng; giữ nguyên các route RAG đang chạy.
\App\Training\Routes::register('AI', 'ai');
