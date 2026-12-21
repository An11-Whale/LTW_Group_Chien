<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Sales; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/sales', '/modules/sales/examples')
    ->middleware(['auth', 'can:access Sales'])->name('modules.sales.index');
ExampleRoutes::register('Sales', 'sales');
