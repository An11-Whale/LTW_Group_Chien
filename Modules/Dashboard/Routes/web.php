<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Dashboard; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/dashboard', '/modules/dashboard/examples')
    ->middleware(['auth', 'can:access Dashboard'])->name('modules.dashboard.index');
ExampleRoutes::register('Dashboard', 'dashboard');
