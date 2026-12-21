<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Purchase; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/purchase', '/modules/purchase/examples')
    ->middleware(['auth', 'can:access Purchase'])->name('modules.purchase.index');
ExampleRoutes::register('Purchase', 'purchase');
