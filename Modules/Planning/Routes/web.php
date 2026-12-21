<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Planning; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/planning', '/modules/planning/examples')
    ->middleware(['auth', 'can:access Planning'])->name('modules.planning.index');
ExampleRoutes::register('Planning', 'planning');
