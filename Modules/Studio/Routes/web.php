<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Studio; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/studio', '/modules/studio/examples')
    ->middleware(['auth', 'can:access Studio'])->name('modules.studio.index');
ExampleRoutes::register('Studio', 'studio');
