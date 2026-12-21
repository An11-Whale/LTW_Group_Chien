<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Employees; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/employees', '/modules/employees/examples')
    ->middleware(['auth', 'can:access Employees'])->name('modules.employees.index');
ExampleRoutes::register('Employees', 'employees');
