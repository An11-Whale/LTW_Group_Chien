<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Timesheets; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/timesheets', '/modules/timesheets/examples')
    ->middleware(['auth', 'can:access Timesheets'])->name('modules.timesheets.index');
ExampleRoutes::register('Timesheets', 'timesheets');
