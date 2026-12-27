<?php

namespace Modules\Knowledge\Services;

use App\Models\User;

class KnowledgeScope
{
    public function key(User $user): string
    {
        $scopes = app()->environment(['local', 'testing'])
            ? require __DIR__.'/../Config/scopes.php'
            : [];

        // Không xác định được đơn vị thì từ chối.
        abort_unless(isset($scopes[$user->email]), 403);

        return $scopes[$user->email];
    }

    // Không dùng can(): Gate::before sẽ cho Super Admin qua hết.
    public function has(User $user, string $permission): bool
    {
        return $user->checkPermissionTo('access Knowledge', 'web')
            && $user->checkPermissionTo($permission, 'web');
    }
}
