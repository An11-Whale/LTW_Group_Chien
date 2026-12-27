<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Http\Requests\StoreArticleRequest;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Policies\ArticlePolicy;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ArticleService
{
    public function __construct(
        private KnowledgeScope $scope,
        private ArticlePolicy $policy,
        private TopicService $topics,
        private AuditWriter $audit,
        private DraftContent $content,
        private SourceSpans $spans,
        private DraftReader $reader,
    ) {}

    public function createDraft(User $user, array $data): Article
    {
        return $this->write($user, $data);
    }

    // Đầu vào nội bộ sau xác nhận của con người. Form công khai không thể tự gắn nhãn AI.
    public function acceptSuggestion(User $user, array $data, array $spans, string $proposal, bool $confirmed): Article
    {
        abort_unless($confirmed && $this->policy->create($user, null), 403);
        $input = Validator::make($data, (new StoreArticleRequest)->rules())->validate();
        Validator::make(compact('spans', 'proposal'), [
            'proposal'=>'required|uuid', 'spans'=>'required|array|min:1|max:32',
            'spans.*.version_id'=>'required|integer|min:1', 'spans.*.start'=>'required|integer|min:0',
            'spans.*.end'=>'required|integer|min:1', 'spans.*.sha256'=>'required|regex:/^[a-f0-9]{64}$/D',
        ])->validate();

        return $this->write($user, $input, null, compact('proposal', 'spans'));
    }

    public function revise(User $user, int $id, array $data): Article
    {
        return $this->write($user, $data, $id);
    }

    private function checkParent(User $user, array $data, ?int $id, bool $lock): void
    {
        $parent = $data['parent_id'];
        if (!$parent) {
            return;
        }
        $query = $this->policy->visibleDrafts($user, Article::query())->where('topic_id', $data['topic_id']);
        if ($lock) {
            $query->lockForUpdate();
        }
        $parents = $query->with('currentVersion')->get()->keyBy('id');
        $seen = $id ? [$id=>true] : [];
        while ($parent !== null) {
            if (!isset($parents[$parent]) || isset($seen[$parent])
                || !$this->spans->readable($user, $parents[$parent]->currentVersion->context ?? [])) {
                throw ValidationException::withMessages(['parent_id'=>'Chọn bài cha cùng chủ đề, còn quyền và không tạo vòng lặp.']);
            }
            $seen[$parent] = true;
            $parent = $parents[$parent]->parent_id;
        }
    }

    public function preview(User $user, array $input, ?int $id): array
    {
        abort_unless($this->policy->create($user, null), 403);
        $data = $this->content->normalize($input);
        abort_unless(in_array($data['topic_id'], array_column($this->topics->writable($user), 'id')), 404);
        if ($id) {
            $draft = $this->reader->detail($user, $id);
            abort_unless($draft['topic_id'] === $data['topic_id'], 404);
            abort_unless($draft['version_number'] === (int) $input['base'], 409);
        }
        $this->checkParent($user, $data, $id, false);
        $render = $this->content->inspect($user, $data, true);
        $this->spans->check($user, $draft['spans'] ?? [], $render['attachments'], false);

        return $render + $data;
    }

    private function write(User $user, array $input, ?int $id = null, array $ai = []): Article
    {
        $scope = $this->scope->key($user);
        $data = $this->content->normalize($input);
        $key = strtolower($input['idempotency_key']);
        $base = (int) ($input['base'] ?? 0);
        $reason = trim($input['reason'] ?? '');
        $payload = !$id && !$ai && !$data['parent_id'] && !$data['files'] && !$data['references']
            ? array_slice($data, 0, 3) : [$data, $base, $reason, $ai];
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        $unique = ['scope_key'=>$scope, 'author_id'=>$user->id, 'idempotency_key'=>$key];

        $save = function () use ($user, $scope, $data, $id, $ai, $key, $base, $reason, $hash, $unique) {
            abort_unless($this->policy->create($user, null), 403);
            $topic = $this->topics->lockWritable($user, $data['topic_id']);
            abort_unless($this->policy->create($user, $topic), 403);
            $article = $id
                ? $this->policy->visibleDrafts($user, Article::query())->where('topic_id', $topic->id)->lockForUpdate()->findOrFail($id)
                : Article::where($unique)->lockForUpdate()->first();
            $this->checkParent($user, $data, $id, true);
            $render = $this->content->inspect($user, $data, true, true);
            $context = $render['snapshot'];
            if ($article) {
                abort_unless($article->status === 'draft', 404);
                if ((int) $article->topic_id !== (int) $topic->id) {
                    $this->topics->lockWritable($user, (int) $article->topic_id);
                }
                $previous = $article->versions()->orderByDesc('version_number')->firstOrFail();
                abort_unless($this->spans->readable($user, $previous->context ?? []), 404);
                $prior = $id ? DB::table('knowledge_draft_requests')
                    ->where(['article_id'=>$id, 'request_key'=>$key])->value('fingerprint') : $article->creation_hash;
                if ($prior) {
                    if (!hash_equals($prior, $hash)) {
                        throw new ConflictHttpException('Khóa đã dùng cho nội dung khác. Hãy tải lại trang.');
                    }
                    return $article;
                }
                if ($base !== (int) $previous->version_number || $key === strtolower($article->idempotency_key)) {
                    throw new ConflictHttpException('Bản nháp đã thay đổi. Hãy kiểm tra phiên bản mới trước khi lưu.');
                }
                $article->update(['parent_id'=>$data['parent_id']]);
                $ai = array_intersect_key($previous->context ?? [], array_flip(['proposal', 'spans']));
            } else {
                $article = Article::create($unique + [
                    'topic_id'=>$topic->id, 'parent_id'=>$data['parent_id'],
                    'status'=>'draft', 'creation_hash'=>$hash,
                ]);
            }

            if ($ai) {
                $context['proposal'] = $ai['proposal'];
                $context['spans'] = $this->spans->check($user, $ai['spans'], $render['attachments'], !$id);
            }
            $number = $id ? $base + 1 : 1;
            $article->versions()->create([
                'version_number'=>$number, 'editor_id'=>$user->id, 'title'=>$data['title'],
                'content'=>$data['content'], 'context'=>$context, 'created_at'=>now('UTC'),
                'change_reason'=>$reason !== '' ? $reason : null,
            ]);
            if ($id) {
                DB::table('knowledge_draft_requests')->insert([
                    'article_id'=>$id, 'revision'=>$number, 'request_key'=>$key, 'fingerprint'=>$hash,
                ]);
            }
            $this->audit->record($user, $scope, $id ? 'article.draft_revised' : 'article.draft_created',
                $article->id, $key, $reason !== '' ? $reason : ($ai ? 'Xác nhận đề nghị có trích dẫn' : 'Tạo bản nháp'));

            return $article;
        };

        try {
            return DB::transaction($save, 3);
        } catch (UniqueConstraintViolationException $e) {
            if ($id || !Article::where($unique)->exists()) {
                throw $e;
            }
            return DB::transaction($save, 3);
        }
    }

    public function drafts(User $user, string $query = ''): array
    {
        return $this->reader->drafts($user, $query);
    }

    public function detail(User $user, int $id, ?int $version = null): array
    {
        return $this->reader->detail($user, $id, $version);
    }
}
