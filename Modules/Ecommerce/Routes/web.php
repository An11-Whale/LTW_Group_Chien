<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Ecommerce; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/ecommerce', '/modules/ecommerce/examples')
    ->middleware(['auth', 'can:access Ecommerce'])->name('modules.ecommerce.index');
ExampleRoutes::register('Ecommerce', 'ecommerce');
