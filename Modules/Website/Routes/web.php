<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Website; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/website', '/modules/website/examples')
    ->middleware(['auth', 'can:access Website'])->name('modules.website.index');
ExampleRoutes::register('Website', 'website');
