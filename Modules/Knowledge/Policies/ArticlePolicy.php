<?php

namespace Modules\Knowledge\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Knowledge\Services\TopicService;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\Topic;
use Modules\Knowledge\Services\KnowledgeScope;

class ArticlePolicy
{
    public function __construct(private KnowledgeScope $scope, private TopicService $topics) {}

    public function create(User $user, ?Topic $topic): bool
    {
        if (! $this->scope->has($user, 'knowledge.articles.create')) {
            return false;
        }

        $key = $this->scope->key($user);

        return $topic === null
            || ($topic->scope_key === $key && $topic->status === 'active');
    }

    // Chỉ thấy nháp của mình, cùng đơn vị, còn quyền.
    public function visibleDrafts(User $user, Builder $query): Builder
    {
        if (! $this->scope->has($user, 'knowledge.articles.create')) {
            return $query->whereRaw('1 = 0');
        }

        $key = $this->scope->key($user);

        return $query->where('scope_key', $key)
            ->where('author_id', $user->id)
            ->where('status', 'draft')
            ->whereIntegerInRaw('topic_id', array_column($this->topics->writable($user), 'id'));
    }

    public function view(User $user, Article $article): bool
    {
        return $this->visibleDrafts($user, Article::query())
            ->whereKey($article->getKey())
            ->exists();
    }
}
