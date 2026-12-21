<?php

namespace App\Training;

use Illuminate\Support\Facades\Route;

/** Được gọi từ từng module để scanner lõi vẫn quản lý module.active như hiện tại. */
final class Routes
{
    public static function register(string $code, string $slug): void
    {
        Route::prefix("modules/{$slug}/examples")->name("modules.{$slug}.examples.")
            ->middleware(['auth', 'can:access '.$code, ProtectExamples::class])->group(function () use ($code) {
                $controller = Controller::class;
                Route::get('/', [$controller, 'index'])->defaults('example_module', $code)->name('index');
                Route::get('/guide/{document}', [$controller, 'guide'])->defaults('example_module', $code)->name('guide');
                Route::post('/records', [$controller, 'store'])->defaults('example_module', $code)->name('store');
                Route::get('/records/{record}', [$controller, 'show'])->whereUuid('record')->defaults('example_module', $code)->name('show');
                Route::get('/records/{record}/revisions/{revision}', [$controller, 'revision'])
                    ->whereUuid('record')->where('revision', '[1-9][0-9]{0,8}')
                    ->defaults('example_module', $code)->name('revision');
                Route::put('/records/{record}', [$controller, 'update'])->whereUuid('record')->defaults('example_module', $code)->name('update');
                Route::post('/records/{record}/checks', [$controller, 'check'])->whereUuid('record')->defaults('example_module', $code)->name('check');
                Route::get('/records/{record}/checks/{run}', [$controller, 'status'])->whereUuid(['record', 'run'])->defaults('example_module', $code)->name('status');
            });
    }
}
