<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Discuss; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/discuss', '/modules/discuss/examples')
    ->middleware(['auth', 'can:access Discuss'])->name('modules.discuss.index');
ExampleRoutes::register('Discuss', 'discuss');
