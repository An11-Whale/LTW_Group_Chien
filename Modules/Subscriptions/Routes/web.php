<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Subscriptions; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/subscriptions', '/modules/subscriptions/examples')
    ->middleware(['auth', 'can:access Subscriptions'])->name('modules.subscriptions.index');
ExampleRoutes::register('Subscriptions', 'subscriptions');
