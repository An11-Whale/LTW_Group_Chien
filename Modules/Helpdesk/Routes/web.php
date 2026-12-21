<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Helpdesk; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/helpdesk', '/modules/helpdesk/examples')
    ->middleware(['auth', 'can:access Helpdesk'])->name('modules.helpdesk.index');
ExampleRoutes::register('Helpdesk', 'helpdesk');
