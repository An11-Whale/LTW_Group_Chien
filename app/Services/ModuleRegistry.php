<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ModuleRegistry
{
    public function all(): array
    {
        $modules = [];
        foreach (File::directories(base_path('Modules')) as $directory) {
            $file = $directory.'/Config/config.php';
            if (! is_file($file)) continue;
            $defaults = require $file;
            $stored = Schema::hasTable('system_modules') ? \App\Models\SystemModule::query()->where('code', basename($directory))->first() : null;
            $modules[] = ['code' => basename($directory), ...$defaults, ...($stored?->only(['label', 'icon', 'color', 'enabled', 'sort_order']) ?? [])];
        }
        usort($modules, fn (array $a, array $b) => ($a['sort_order'] ?? 999) <=> ($b['sort_order'] ?? 999));
        return $modules;
    }

    public function update(string $code, array $attributes): array
    {
        $path = base_path("Modules/{$code}/Config/config.php");
        abort_unless(is_file($path), 404);
        $config = require $path;
        $config['enabled'] = (bool) ($attributes['enabled'] ?? $config['enabled'] ?? true);
        $config['label'] = $attributes['label'] ?? $config['label'];
        $config['sort_order'] = (int) ($attributes['sort_order'] ?? $config['sort_order'] ?? 999);
        // Runtime edits belong in the database; module metadata remains a safe default.
        \App\Models\SystemModule::updateOrCreate(['code' => $code], $config);
        return $config;
    }
}
