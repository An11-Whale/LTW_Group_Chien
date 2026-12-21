<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:EmailMarketing; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/emailmarketing', '/modules/emailmarketing/examples')
    ->middleware(['auth', 'can:access EmailMarketing'])->name('modules.emailmarketing.index');
ExampleRoutes::register('EmailMarketing', 'emailmarketing');
