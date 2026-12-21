<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Documents; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/documents', '/modules/documents/examples')
    ->middleware(['auth', 'can:access Documents'])->name('modules.documents.index');
ExampleRoutes::register('Documents', 'documents');
