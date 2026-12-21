<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Manufacturing; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/manufacturing', '/modules/manufacturing/examples')
    ->middleware(['auth', 'can:access Manufacturing'])->name('modules.manufacturing.index');
ExampleRoutes::register('Manufacturing', 'manufacturing');
