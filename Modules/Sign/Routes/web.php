<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Sign; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/sign', '/modules/sign/examples')
    ->middleware(['auth', 'can:access Sign'])->name('modules.sign.index');
ExampleRoutes::register('Sign', 'sign');
