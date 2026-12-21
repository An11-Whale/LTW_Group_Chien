<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleIsActive
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $metadata = base_path("Modules/{$module}/Config/config.php");
        abort_unless(is_file($metadata), 404);
        $config = require $metadata;
        $enabled = \Illuminate\Support\Facades\Schema::hasTable('system_modules')
            ? \App\Models\SystemModule::query()->where('code', $module)->value('enabled')
            : null;
        abort_unless((bool) ($enabled ?? $config['enabled'] ?? true), 404);
        return $next($request);
    }
}
