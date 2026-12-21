<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Project; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/project', '/modules/project/examples')
    ->middleware(['auth', 'can:access Project'])->name('modules.project.index');
ExampleRoutes::register('Project', 'project');
