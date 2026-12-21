<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Knowledge; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/knowledge', '/modules/knowledge/examples')
    ->middleware(['auth', 'can:access Knowledge'])->name('modules.knowledge.index');
ExampleRoutes::register('Knowledge', 'knowledge');
