<?php

namespace Modules\Knowledge\Policies;

use App\Models\SystemModule;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Modules\Knowledge\Services\KnowledgeScope;

final class AttachmentPolicy
{
    public function __construct(private KnowledgeScope $scope) {}

    public function problem(User $user): ?string
    {
        if (!$this->scope->has($user, 'knowledge.articles.create')) {
            return 'Bạn không có quyền quản lý tệp đính kèm.';
        }
        $enabled = SystemModule::where('code', 'Knowledge')->value('enabled');
        if (!($enabled ?? (require __DIR__.'/../Config/config.php')['enabled'] ?? true)) {
            return 'Phân hệ Kiến thức đang tắt.';
        }
        $this->scope->key($user);

        return null;
    }

    public function owned(User $user, Builder $query): Builder
    {
        abort_if($this->problem($user) !== null, 403);

        return $query->where('owner_id', $user->id)->where('scope_key', $this->scope->key($user));
    }
}
