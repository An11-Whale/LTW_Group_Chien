<?php

namespace Modules\\Subscriptions\\Providers;

use Illuminate\\Support\\Facades\\Route;
use Illuminate\\Support\\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $viewsPath = __DIR__.'/../Resources/views';

        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, 'subscriptions');
        }

        $migrationsPath = __DIR__.'/../Database/Migrations';

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }

        $apiRoutesPath = __DIR__.'/../Routes/api.php';

        if (is_file($apiRoutesPath)) {
            Route::middleware(['api', 'module.active:Subscriptions'])
                ->prefix('api')
                ->group($apiRoutesPath);
        }
    }
}
