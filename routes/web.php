<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SystemModuleController;
use App\Http\Controllers\Auth\LoginController;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/', HomeController::class)->name('home');
Route::middleware(['auth', 'super-admin'])->prefix('admin')->group(function (): void {
    Route::get('/system-config', [SystemModuleController::class, 'index'])->name('admin.system-config');
    Route::patch('/system-config/{module}', [SystemModuleController::class, 'update'])->name('admin.system-config.update');
});
