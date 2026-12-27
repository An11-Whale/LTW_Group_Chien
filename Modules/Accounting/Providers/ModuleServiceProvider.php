<?php

namespace Modules\Accounting\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $optionsPath = __DIR__.'/../Config/options.php';
        if (is_file($optionsPath)) {
            $this->mergeConfigFrom($optionsPath, 'accounting_options');
        }
    }

    public function boot(): void
    {
        $viewsPath = __DIR__.'/../Resources/views';
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, 'accounting');
        }

        $migrationsPath = __DIR__.'/../Database/Migrations';
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }
}
