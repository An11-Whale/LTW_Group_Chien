<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:POS; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/pos', '/modules/pos/examples')
    ->middleware(['auth', 'can:access POS'])->name('modules.pos.index');
ExampleRoutes::register('POS', 'pos');
