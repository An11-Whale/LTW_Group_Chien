<?php

require __DIR__.'/bootstrap.php';
requireTestDatabase();

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Knowledge\Database\Seeders\KnowledgePermissionSeeder;
use Modules\Knowledge\Services\ArticleService;
use Modules\Knowledge\Services\TopicService;
use Spatie\Permission\Models\Permission;

function check(bool $ok, string $label): void
{
    if (! $ok) throw new RuntimeException('FAIL: '.$label);
    echo "OK: $label\n";
}

DB::beginTransaction();
try {
    (new KnowledgePermissionSeeder)->run();
    Permission::firstOrCreate(['name' => 'access Knowledge', 'guard_name' => 'web']);
    $make = fn (string $email) => User::firstOrCreate(
        ['email' => $email],
        ['name' => 'Test', 'password' => \Illuminate\Support\Str::random(32)],
    );
    $author = $make('e.author@erp.test');
    $reader = $make('e.reader@erp.test');
    $author->givePermissionTo('access Knowledge', 'knowledge.topics.create', 'knowledge.articles.create');
    $reader->givePermissionTo('access Knowledge');

    $topic = app(TopicService::class)->create($author, [
        'name' => 'Thẻ nhân viên', 'idempotency_key' => (string) Str::uuid(),
    ]);

    $service = app(ArticleService::class);
    $data = [
        'topic_id' => $topic->id, 'title' => 'Cấp lại thẻ',
        'content' => "## Chuẩn bị\nGhi mã nhân viên.", 'idempotency_key' => (string) Str::uuid(),
    ];
    $article = $service->createDraft($author, $data);
    check($article->versions()->count() === 1, 'lưu được nháp v1');
    check($service->createDraft($author, $data)->id === $article->id, 'gửi lặp không nhân đôi');
    check(collect($service->drafts($author))->contains('id', $article->id), 'tác giả thấy nháp');
    check($service->drafts($reader) === [], 'người đọc không thấy nháp trong danh sách');

    try {
        $service->detail($reader, $article->id);
        check(false, 'người đọc không được mở nháp');
    } catch (ModelNotFoundException) {
        check(true, 'người đọc mở nháp bị 404');
    }
} finally {
    DB::rollBack();
}
