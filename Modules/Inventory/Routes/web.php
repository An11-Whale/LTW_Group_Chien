<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Inventory; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/inventory', '/modules/inventory/examples')
    ->middleware(['auth', 'can:access Inventory'])->name('modules.inventory.index');
ExampleRoutes::register('Inventory', 'inventory');
