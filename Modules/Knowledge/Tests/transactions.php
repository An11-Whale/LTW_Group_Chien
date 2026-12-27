<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Knowledge\Services\{ArticleService, TopicService};
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/bootstrap.php';
requireTestDatabase();

$counts = fn () => array_map(fn ($table) => DB::table('knowledge_'.$table)->count(),
    ['articles','article_versions','audits']);
$actor = User::whereEmail('tacgia@erp.test')->sole();
$topics = app(TopicService::class);
$articles = app(ArticleService::class);
DB::beginTransaction();
try {
    $root = $topics->create($actor, ['name'=>'Gốc riêng','idempotency_key'=>(string) Str::uuid()]);
    $child = $topics->create($actor, ['name'=>'Nhánh riêng','parent_id'=>$root->id,'idempotency_key'=>(string) Str::uuid()]);
    $input = ['title'=>'Kiểm thử giao dịch','topic_id'=>$child->id,'content'=>'Bài thử','idempotency_key'=>(string) Str::uuid()];
    $before = $counts();
    $target = '';
    DB::connection()->beforeExecuting(function ($sql) use (&$target) {
        if ($target !== '' && str_starts_with(strtolower($sql), 'insert into') && str_contains($sql, $target)) {
            throw new RuntimeException('test-'.$target);
        }
    });
    foreach (['knowledge_article_versions', 'knowledge_audits'] as $table) {
        $target = $table;
        $caught = false;
        try {
            $articles->createDraft($actor, $input);
        } catch (RuntimeException $e) {
            $caught = $e->getMessage() === 'test-'.$table;
        } finally {
            $target = '';
        }
        verify($caught && $before === $counts(), "K09 rollback $table");
    }
    $article = $articles->createDraft($actor, $input);
    $before = $counts();
    foreach ([$child, $root] as $topic) {
        config(['knowledge.exclusions'=>[$actor->email=>['write'=>[$topic->id]]]]);
        verify(!in_array($child->id, array_column($topics->writable($actor), 'id'), true)
            && in_array($child->id, array_column($topics->parents($actor), 'id'), true)
            && !in_array($article->id, array_column($articles->drafts($actor), 'id'), true),
            "K11 lọc quyền viết riêng trên chủ đề $topic->id");
        foreach ([$input, ['idempotency_key'=>(string) Str::uuid()] + $input] as $data) {
            $code = 0;
            try {
                $articles->createDraft($actor, $data);
            } catch (HttpException $e) {
                $code = $e->getStatusCode();
            }
            verify($code === 404 && $before === $counts(), 'K11 không trả kết quả cũ hoặc ghi trái quyền');
        }
    }
} finally {
    DB::rollBack();
}
