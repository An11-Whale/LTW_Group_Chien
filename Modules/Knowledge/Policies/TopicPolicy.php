<?php

namespace Modules\Knowledge\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Knowledge\Models\Topic;
use Modules\Knowledge\Services\KnowledgeScope;

class TopicPolicy
{
    public function __construct(private KnowledgeScope $scope) {}

    public function canCreateTopics(User $user): bool
    {
        return $this->scope->has($user, 'knowledge.topics.create');
    }

    private function excluded(User $user, string $purpose): array
    {
        return app()->environment(['local', 'testing'])
            ? (config('knowledge.exclusions', [])[$user->email][$purpose] ?? [])
            : [];
    }

    public function create(User $user, ?Topic $parent): bool
    {
        if (! $this->canCreateTopics($user)) {
            return false;
        }

        $key = $this->scope->key($user);

        return $parent === null
            || ($parent->scope_key === $key && $parent->status === 'active'
                && !in_array($parent->id, $this->excluded($user, 'parent'), true));
    }

    public function allowed(User $user, Builder $query, string $purpose): Builder
    {
        $permission = match ($purpose) {
            'parent' => 'knowledge.topics.create',
            'write' => 'knowledge.articles.create',
            default => null,
        };

        if ($permission === null || ! $this->scope->has($user, $permission)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('scope_key', $this->scope->key($user))
            ->where('status', 'active')
            ->whereNotIn('id', $this->excluded($user, $purpose));
    }
}
