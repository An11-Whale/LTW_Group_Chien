<?php

namespace Modules\Knowledge\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Knowledge\Services\AttachmentService;
use Modules\Knowledge\Http\Requests\StoreArticleRequest;
use Modules\Knowledge\Policies\ArticlePolicy;
use Modules\Knowledge\Policies\TopicPolicy;
use Modules\Knowledge\Services\ArticleService;
use Modules\Knowledge\Services\TopicService;

class ArticleController
{
    public function __construct(
        private ArticleService $articles,
        private AttachmentService $sources,
        private TopicService $topics,
    ) {}

    public function index(Request $request, ArticlePolicy $articlePolicy, TopicPolicy $topicPolicy): View
    {
        $user = $request->user();
        $query = trim($request->validate(['q'=>'nullable|string|max:150'])['q'] ?? '');
        $parents = $this->topics->parents($user);
        $canCreateRoot = $topicPolicy->create($user, null);
        $canCreateTopic = $canCreateRoot || $parents !== [];

        return view('knowledge::index', [
            'articles' => $this->articles->drafts($user, $query),
            'query' => $query,
            'parents' => $parents,
            'canCreateRoot' => $canCreateRoot,
            'canCreateTopic' => $canCreateTopic,
            'canCreateArticle' => $articlePolicy->create($user, null),
            'topicKey' => $canCreateTopic ? (string) Str::uuid() : null,
        ]);
    }

    public function create(Request $request, ArticlePolicy $policy): View
    {
        abort_unless($policy->create($request->user(), null), 403);

        return $this->form($request, null);
    }

    public function edit(Request $request, int $article): View
    {
        return $this->form($request, $this->articles->detail($request->user(), $article));
    }

    private function form(Request $request, ?array $draft): View
    {
        $user = $request->user();
        $problem = $this->sources->problem($user);

        return view('knowledge::articles.create', [
            'draft'=>$draft, 'problem'=>$problem,
            'attachments'=>$problem ? [] : $this->sources->available($user),
            'choices'=>$this->articles->drafts($user),
            'topics' => $this->topics->writable($request->user()),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function preview(StoreArticleRequest $request, ?int $article = null): View
    {
        return view('knowledge::articles.preview', [
            'article'=>$this->articles->preview($request->user(), $request->validated(), $article),
        ]);
    }

    public function update(StoreArticleRequest $request, int $article): Response
    {
        $this->articles->revise($request->user(), $article, $request->validated());

        return redirect()->route('modules.knowledge.articles.show', $article)->with('status', 'Đã lưu phiên bản mới.');
    }

    public function store(StoreArticleRequest $request): Response
    {
        try {
            $this->articles->createDraft($request->user(), $request->validated());
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return response($e->getMessage(), 409, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return redirect()->route('modules.knowledge.index')->with('status', 'Đã lưu bản nháp.');
    }

    public function show(Request $request, int $article): View
    {
        $version = $request->query('v');
        abort_if($version !== null && (!is_string($version) || !preg_match('/^[1-9][0-9]{0,8}$/D', $version)), 404);
        return view('knowledge::articles.show', [
            'article' => $this->articles->detail($request->user(), $article, $version),
        ]);
    }
}
