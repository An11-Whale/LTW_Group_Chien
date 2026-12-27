<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Knowledge\Models\{Article, ArticleVersion};
use Modules\Knowledge\Policies\ArticlePolicy;

final class DraftReader
{
    public function __construct(
        private ArticlePolicy $policy,
        private DraftContent $content,
        private AttachmentService $sources,
        private SourceSpans $spans,
    ) {}

    private function row(Article $article, ArticleVersion $version): array
    {
        return [
            'id'=>(int) $article->id, 'title'=>$version->title,
            'topic_id'=>(int) $article->topic_id, 'topic_name'=>$article->topic->name,
            'parent_id'=>$version->context['parent_id'] ?? null, 'status'=>$article->status,
            'version_number'=>(int) $version->version_number,
            'modified'=>Carbon::parse($version->created_at, 'UTC')->timezone(config('knowledge.drafts.timezone'))->format('d/m/Y H:i P'),
        ];
    }

    public function drafts(User $user, string $query): array
    {
        $drafts = $this->policy->visibleDrafts($user, Article::query())
            ->with(['topic', 'currentVersion'])->orderByDesc('id')->get();
        $ids = $drafts->flatMap(fn ($a) => array_column($a->currentVersion?->context['sources'] ?? [], 'version_id'))->unique()->all();
        $available = $ids && !$this->sources->problem($user) ? $this->sources->available($user, $ids) : [];
        $rows = [];
        foreach ($drafts as $article) {
            $v = $article->currentVersion;
            if (!$v || array_diff(array_column($v->context['spans'] ?? [], 'version_id'), array_keys($available))) {
                continue;
            }
            if ($query !== '' && mb_stripos($v->title, $query) === false && mb_stripos($v->content, $query) === false) {
                continue;
            }
            $unavailable = array_diff(array_column($v->context['sources'] ?? [], 'version_id'), array_keys($available));
            $rows[$article->id] = $this->row($article, $v) + [
                'missing'=>($v->context['missing'] ?? config('knowledge.drafts.require_sources')) || $unavailable,
            ];
        }

        // Chỉ dựng cây từ các bài được phép xuất hiện trong kết quả.
        $children = [];
        foreach ($rows as $row) {
            $parent = $row['parent_id'];
            $children[isset($rows[$parent]) ? $parent : 0][] = $row;
        }
        $stack = array_reverse($children[0] ?? []);
        $result = [];
        while ($row = array_pop($stack)) {
            $depth = $row['depth'] ?? 0;
            $result[] = $row + ['depth'=>$depth];
            foreach (array_reverse($children[$row['id']] ?? []) as $child) {
                $stack[] = $child + ['depth'=>$depth + 1];
            }
        }

        return $result;
    }

    public function detail(User $user, int $id, ?int $number = null): array
    {
        $article = $this->policy->visibleDrafts($user, Article::query())->with('topic')->findOrFail($id);
        $versions = $article->versions()->orderByDesc('version_number');
        $numbers = (clone $versions)->pluck('version_number')->all();
        $v = $versions->where('version_number', $number ?? $numbers[0])->firstOrFail();
        $ctx = $v->context ?? [];
        abort_unless($this->spans->readable($user, $ctx), 404);
        $row = $this->row($article, $v) + $ctx + ['content'=>$v->content, 'files'=>[], 'references'=>[]];
        $render = $this->content->inspect($user, $row, false);
        $parent = $row['parent_id'] ? $this->policy->visibleDrafts($user, Article::query())
            ->with('currentVersion')->find($row['parent_id'])?->currentVersion : null;

        return $render + $row + [
            'parent_title'=>$parent && $this->spans->readable($user, $parent->context ?? []) ? $parent->title : null,
            'versions'=>$numbers, 'reason'=>$v->change_reason, 'responsible'=>$user->email,
        ];
    }
}
