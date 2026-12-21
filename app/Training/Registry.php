<?php

namespace App\Training;

use App\Models\SystemModule;
use App\Models\User;

final class Registry
{
    public function workflow(string $code): Workflow
    {
        // Tên module xuất phát từ defaults của route, không bao giờ lấy từ body/query.
        abort_unless(preg_match('/^[A-Za-z]+$/D', $code)
            && is_file(base_path("Modules/{$code}/Config/config.php")), 404);
        $class = "Modules\\{$code}\\Examples\\Workflow";
        abort_unless(class_exists($class) && is_subclass_of($class, Workflow::class), 404);
        return app($class);
    }

    public function metadata(string $code): array
    {
        $this->workflow($code);
        return require base_path("Modules/{$code}/Config/config.php");
    }

    public function mayRun(string $code, ?User $user): bool
    {
        if (!$user || !$user->can('access '.$code)) return false;
        $defaults = $this->metadata($code);
        if (($defaults['enabled'] ?? true) !== true) return false;
        return (bool)(SystemModule::where('code', $code)->value('enabled') ?? true);
    }
}
