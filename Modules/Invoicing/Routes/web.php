<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Invoicing; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/invoicing', '/modules/invoicing/examples')
    ->middleware(['auth', 'can:access Invoicing'])->name('modules.invoicing.index');
ExampleRoutes::register('Invoicing', 'invoicing');
