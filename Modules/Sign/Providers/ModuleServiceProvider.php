<?php

namespace Modules\Sign\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Sign\Http\Middleware\ForceJsonResponse;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Policies\SignDocumentPolicy;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/options.php', 'sign_options');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sign');
        Gate::policy(SignDocument::class, SignDocumentPolicy::class);

        if (! $this->app->routesAreCached()) {
            Route::prefix('api/sign/v1')
                ->name('api.sign.v1.')
                ->middleware([ForceJsonResponse::class, 'api', 'auth:sanctum', 'module.active:Sign', 'can:access Sign'])
                ->group(__DIR__.'/../Routes/api.php');
        }
    }
}
