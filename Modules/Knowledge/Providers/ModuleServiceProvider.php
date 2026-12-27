<?php

namespace Modules\Knowledge\Providers;

use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Chỉ giữ thụt lề Markdown trên form soạn. Request tự chuẩn hóa tiêu đề.
        TrimStrings::skipWhen(fn (Request $request) =>
            $request->isMethod('post') && $request->is('modules/knowledge/articles', 'modules/knowledge/articles/*')
        );
        $this->mergeConfigFrom(__DIR__.'/../Config/topic_exclusions.php', 'knowledge.exclusions');
        $this->mergeConfigFrom(__DIR__.'/../Config/drafts.php', 'knowledge.drafts');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'knowledge');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
