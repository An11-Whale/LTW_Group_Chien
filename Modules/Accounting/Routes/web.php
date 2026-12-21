<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Accounting; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/accounting', '/modules/accounting/examples')
    ->middleware(['auth', 'can:access Accounting'])->name('modules.accounting.index');
ExampleRoutes::register('Accounting', 'accounting');
