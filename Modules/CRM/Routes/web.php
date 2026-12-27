<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:CRM; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/crm', '/modules/crm/examples')
    ->middleware(['auth', 'can:access CRM'])->name('modules.crm.index');
ExampleRoutes::register('CRM', 'crm');

require __DIR__.'/leads.php';
require __DIR__.'/pipeline_activities.php';
