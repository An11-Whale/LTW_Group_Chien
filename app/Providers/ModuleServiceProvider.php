<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (glob(base_path('Modules/*/Providers/ModuleServiceProvider.php')) as $provider) {
            $name = basename(dirname($provider, 2));
            $this->app->register("Modules\\{$name}\\Providers\\ModuleServiceProvider");
        }
    }

    public function boot(): void
    {
        foreach (File::directories(base_path('Modules')) as $directory) {
            $name = basename($directory);
            $metadata = $directory.'/Config/config.php';
            if (! is_file($metadata)) continue;
            $module = require $metadata;
            if (($module['enabled'] ?? true) !== true) continue;
            $routes = $directory.'/Routes/web.php';
            if (is_file($routes)) {
                Route::middleware(['web', 'module.active:'.$name])->group($routes);
            }
        }
    }
}
